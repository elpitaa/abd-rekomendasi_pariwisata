"""Analisis big data TripMatch dengan Apache Spark (PySpark).

Perintah:
  python wisata_spark.py search "tempatnya indah dan bersih"   -> pencarian TF-IDF
  python wisata_spark.py cluster                               -> K-Means + silhouette
  python wisata_spark.py benchmark                             -> skenario big data (skala data)
Semua perintah mencatat waktu komputasi tiap tahap ke spark/output/waktu_komputasi.csv
"""
import argparse
import csv
import os
import sys
import time
from datetime import datetime

from pyspark.ml import Pipeline
from pyspark.ml.clustering import KMeans
from pyspark.ml.evaluation import ClusteringEvaluator
from pyspark.ml.feature import (HashingTF, IDF, Normalizer, RegexTokenizer,
                                StandardScaler, StopWordsRemover, VectorAssembler)
from pyspark.ml.linalg import SparseVector
from pyspark.sql import SparkSession, functions as F

BASE = os.path.dirname(os.path.abspath(__file__))
DATA = os.environ.get("WISATA_CSV", os.path.join(BASE, "..", "database", "data_wisata_final.csv"))
OUT = os.path.join(BASE, "output")
os.makedirs(OUT, exist_ok=True)
LOG = os.path.join(OUT, "waktu_komputasi.csv")

STOPWORDS_ID = [
    "yang", "dan", "di", "ke", "dari", "untuk", "dengan", "juga", "wah", "ini", "itu", "atau",
    "ada", "bisa", "banyak", "sangat", "agak", "cari", "carikan", "tempat", "wisata", "yg", "dg",
    "nya", "pada", "karena", "serta", "saya", "aku", "mau", "ingin", "dong", "deh", "sih",
]


def get_spark(master="local[*]"):
    spark = (SparkSession.builder.master(master).appName("TripMatch-BigData")
             .config("spark.driver.memory", "2g")
             .config("spark.sql.shuffle.partitions", "8")
             .config("spark.ui.enabled", "false")
             .getOrCreate())
    spark.sparkContext.setLogLevel("ERROR")
    return spark


class Timer:
    """Catat waktu tiap tahap. Spark itu lazy, jadi tiap tahap dipaksa jalan dengan action."""

    def __init__(self, skenario):
        self.skenario = skenario

    def run(self, tahap, fn, baris=0):
        t0 = time.perf_counter()
        hasil = fn()
        detik = time.perf_counter() - t0
        print(f"[waktu] {tahap:<28} {detik:8.3f} detik")
        baru = not os.path.exists(LOG)
        with open(LOG, "a", newline="") as f:
            w = csv.writer(f)
            if baru:
                w.writerow(["waktu_catat", "skenario", "tahap", "jumlah_baris", "detik"])
            w.writerow([datetime.now().isoformat(timespec="seconds"), self.skenario, tahap, baris, round(detik, 4)])
        return hasil


def load(spark):
    df = (spark.read.option("header", True).option("multiLine", True).option("escape", '"')
          .csv(DATA, inferSchema=True))
    return df.withColumn("deskripsi", F.coalesce(F.col("deskripsi"), F.lit("")))


def perbesar(df, faktor):
    """Skenario big data: replikasi data + noise supaya tiap baris tidak identik."""
    if faktor <= 1:
        return df.withColumn("uid", F.monotonically_increasing_id())
    kali = F.explode(F.sequence(F.lit(1), F.lit(faktor)))
    out = df.withColumn("salinan", kali)
    out = (out.withColumn("harga", F.greatest(F.lit(0.0), F.col("harga") * (1 + (F.rand(1) - 0.5) * 0.2)))
              .withColumn("rating", F.least(F.lit(5.0), F.col("rating") + (F.rand(2) - 0.5) * 0.2))
              .withColumn("durasi", F.greatest(F.lit(10.0), F.col("durasi") * (1 + (F.rand(3) - 0.5) * 0.2)))
              .withColumn("uid", F.monotonically_increasing_id()))
    return out


def pipeline_teks(num_features=1 << 14):
    # "tempatnya" -> "tempat": buang akhiran -nya supaya query alami cocok dengan deskripsi
    return Pipeline(stages=[
        RegexTokenizer(inputCol="teks", outputCol="kata", pattern="[^a-z0-9]+", minTokenLength=2),
        StopWordsRemover(inputCol="kata", outputCol="kata_bersih", stopWords=STOPWORDS_ID),
        HashingTF(inputCol="kata_bersih", outputCol="tf", numFeatures=num_features),
        IDF(inputCol="tf", outputCol="tfidf"),
        Normalizer(inputCol="tfidf", outputCol="vec", p=2.0),
    ])


def siapkan_teks(df):
    gabung = F.concat_ws(" ", "nama", "kota", "kategori", "pengalaman", "deskripsi")
    t = F.lower(gabung)
    t = F.regexp_replace(t, r"(\w{3,})nya\b", "$1")
    return df.withColumn("teks", t)


def cosine_udf(q_vec):
    q = dict(zip(q_vec.indices.tolist(), q_vec.values.tolist()))

    @F.udf("double")
    def hitung(v):
        if v is None:
            return 0.0
        return float(sum(val * q.get(i, 0.0) for i, val in zip(v.indices, v.values)))
    return hitung


def cmd_search(spark, query, top=5):
    tm = Timer("search")
    df = tm.run("load_csv", lambda: load(spark).cache(), 0)
    n = df.count()
    docs = siapkan_teks(df)
    model = tm.run("latih_tfidf", lambda: pipeline_teks().fit(docs), n)
    vec = tm.run("transform_dokumen", lambda: _cache_count(model.transform(docs)), n)
    q_df = siapkan_teks(spark.createDataFrame([("", "", "", "", query)],
                                             "nama string, kota string, kategori string, pengalaman string, deskripsi string"))
    q_vec = model.transform(q_df).select("vec").first()["vec"]
    hasil = tm.run("hitung_cosine_top_k", lambda: (
        vec.withColumn("skor", cosine_udf(q_vec)("vec"))
        .withColumn("skor_akhir", F.col("skor") * 0.8 + (F.col("rating") / 5.0) * 0.2)
        .filter("skor > 0").orderBy(F.desc("skor_akhir"))
        .select("place_id", "nama", "kota", "kategori", "rating", "harga", "skor", "skor_akhir")
        .limit(top).toPandas()), n)
    print(f'\nQuery: "{query}"\n')
    print(hasil.to_string(index=False) if len(hasil) else "Tidak ada yang cocok.")
    hasil.to_csv(os.path.join(OUT, "hasil_search.csv"), index=False)


def _cache_count(df):
    df = df.cache()
    df.count()
    return df


def cmd_cluster(spark, df=None, skenario="cluster", k=4):
    tm = Timer(skenario)
    df = df if df is not None else load(spark)
    n = df.count()
    fitur = ["harga", "rating", "durasi"]
    asm = VectorAssembler(inputCols=fitur, outputCol="fitur_raw")
    data = tm.run("assemble_fitur", lambda: _cache_count(asm.transform(df.dropna(subset=fitur))), n)
    sc = tm.run("scaling", lambda: StandardScaler(inputCol="fitur_raw", outputCol="fitur", withMean=True).fit(data), n)
    scaled = _cache_count(sc.transform(data))
    model = tm.run("latih_kmeans", lambda: KMeans(k=k, seed=42, featuresCol="fitur", maxIter=20).fit(scaled), n)
    pred = tm.run("prediksi_cluster", lambda: _cache_count(model.transform(scaled)), n)
    sil = tm.run("evaluasi_silhouette", lambda: ClusteringEvaluator(featuresCol="fitur").evaluate(pred), n)
    print(f"\nK-Means k={k}  silhouette={sil:.4f}  baris={n}")
    pred.groupBy("prediction").agg(F.count("*").alias("jumlah"), F.round(F.avg("rating"), 2).alias("rating_rata2"),
                                   F.round(F.expr("percentile_approx(harga, 0.5)"), 0).alias("harga_median"),
                                   F.round(F.avg("durasi"), 1).alias("durasi_rata2")).orderBy("prediction").show()
    return sil


def cmd_benchmark(spark, skala):
    from sklearn.cluster import KMeans as SkKMeans
    from sklearn.preprocessing import StandardScaler as SkScaler
    import pandas as pd

    dasar = load(spark).cache()
    dasar.count()
    ringkas = []
    for faktor in skala:
        besar = perbesar(dasar, faktor).cache()
        n = besar.count()
        print(f"\n=== Skala x{faktor}: {n:,} baris ===")
        t0 = time.perf_counter()
        cmd_cluster(spark, besar, skenario=f"spark_x{faktor}")
        t_spark = time.perf_counter() - t0

        t0 = time.perf_counter()
        pdf = besar.select("harga", "rating", "durasi").toPandas()
        x = SkScaler().fit_transform(pdf.values)
        SkKMeans(n_clusters=4, n_init=1, max_iter=20, random_state=42).fit(x)
        t_pandas = time.perf_counter() - t0
        print(f"[waktu] pandas+sklearn kmeans    {t_pandas:8.3f} detik")
        ringkas.append({"skala": f"x{faktor}", "baris": n, "spark_detik": round(t_spark, 2),
                        "pandas_sklearn_detik": round(t_pandas, 2)})
        besar.unpersist()
    pd.DataFrame(ringkas).to_csv(os.path.join(OUT, "benchmark_skala.csv"), index=False)
    print("\n", pd.DataFrame(ringkas).to_string(index=False))


if __name__ == "__main__":
    ap = argparse.ArgumentParser()
    sub = ap.add_subparsers(dest="cmd", required=True)
    s = sub.add_parser("search"); s.add_argument("query")
    sub.add_parser("cluster")
    b = sub.add_parser("benchmark"); b.add_argument("--skala", type=int, nargs="+", default=[1, 100, 1000, 3000])
    a = ap.parse_args()
    spark = get_spark()
    try:
        if a.cmd == "search":
            cmd_search(spark, a.query)
        elif a.cmd == "cluster":
            cmd_cluster(spark)
        else:
            cmd_benchmark(spark, a.skala)
    finally:
        spark.stop()
