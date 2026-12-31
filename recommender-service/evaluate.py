# -*- coding: utf-8 -*-
from __future__ import annotations

import numpy as np
import pandas as pd
from sqlalchemy import text

from app.collaborative import collaborative_engine
from app.database import engine
from app.demographic import demographic_engine
from app.hybrid import hybrid_engine
from app.recommender import recommender_engine


def load_tables():
    with engine.connect() as conn:
        df_u = pd.read_sql(text("SELECT * FROM users"), conn)
        df_w = pd.read_sql(text("SELECT * FROM wisatas"), conn)
        df_i = pd.read_sql(
            text(
                "SELECT user_id, wisata_id, rating "
                "FROM interaksis WHERE rating IS NOT NULL AND rating > 0"
            ),
            conn,
        )
    return df_u, df_w, df_i


def calc_metrics(pairs: list[tuple[float, float]]) -> dict:
    if not pairs:
        return {"count": 0, "mae": None, "rmse": None}
    actuals = np.array([a for a, _ in pairs], dtype=float)
    preds = np.array([p for _, p in pairs], dtype=float)
    mae = float(np.mean(np.abs(actuals - preds)))
    rmse = float(np.sqrt(np.mean((actuals - preds) ** 2)))
    return {"count": len(pairs), "mae": round(mae, 4), "rmse": round(rmse, 4)}


def extract_predicted_rating(entry: dict) -> float:
    if entry.get("predicted_rating") is not None:
        return float(entry["predicted_rating"])
    return float(entry["similarity_score"]) * 5.0


def evaluate_loocv(df_w: pd.DataFrame, df_i: pd.DataFrame, k_values=(2, 3, 5)):
    """Leave-One-Out CV untuk membandingkan Item-CF, User-CF (k), dan Global Mean baseline."""
    total = len(df_i)
    baseline_pairs = []
    item_cf_pairs = []
    user_cf_pairs = {k: [] for k in k_values}

    for idx in range(total):
        test_row = df_i.iloc[idx]
        uid = int(test_row["user_id"])
        wid = int(test_row["wisata_id"])
        actual = float(test_row["rating"])

        train_df = df_i.drop(df_i.index[idx]).reset_index(drop=True)

        # Baseline: rata-rata global data latih
        global_mean = float(train_df["rating"].mean())
        baseline_pairs.append((actual, global_mean))

        # Latih ulang collaborative engine pada train_df (tanpa kebocoran data uji)
        collaborative_engine.load_data(df_wisata=df_w, df_interaksi=train_df)

        # Item-Based CF
        item_scores = collaborative_engine.score_all_items_item_based(uid)
        if wid in item_scores:
            item_cf_pairs.append((actual, extract_predicted_rating(item_scores[wid])))

        # User-Based CF untuk beberapa variasi k
        for k in k_values:
            user_scores = collaborative_engine.score_all_items_user_based(uid, k=k)
            if wid in user_scores:
                user_cf_pairs[k].append((actual, extract_predicted_rating(user_scores[wid])))

    print("\n=== 2. EVALUASI LEAVE-ONE-OUT CV (MAE & RMSE, Skala 1-5) ===")
    print(f"Total rating dievaluasi : {total}")

    rows = [("Global Mean (Baseline)", calc_metrics(baseline_pairs))]
    rows.append(("Item-Based CF", calc_metrics(item_cf_pairs)))
    for k in k_values:
        rows.append((f"User-Based CF (k={k})", calc_metrics(user_cf_pairs[k])))

    print(f"{'Metode':<26} | {'Terprediksi':>12} | {'Coverage':>8} | {'MAE':>7} | {'RMSE':>7}")
    print("-" * 74)
    for label, m in rows:
        cov = (m["count"] / total * 100.0) if total > 0 else 0.0
        mae_s = f"{m['mae']:.4f}" if m["mae"] is not None else "N/A"
        rmse_s = f"{m['rmse']:.4f}" if m["rmse"] is not None else "N/A"
        print(f"{label:<26} | {m['count']:>5}/{total:<6} | {cov:>7.1f}% | {mae_s:>7} | {rmse_s:>7}")


def compare_top_n(df_u: pd.DataFrame, df_w: pd.DataFrame, df_i: pd.DataFrame, top_n: int = 6):
    recommender_engine.load_data_and_train()
    demographic_engine.load_data(df_users=df_u, df_wisata=df_w, df_interaksi=df_i)
    collaborative_engine.load_data(df_wisata=df_w, df_interaksi=df_i)

    rated_counts = df_i.groupby("user_id").size().to_dict()
    active_uid = int(max(rated_counts, key=rated_counts.get)) if rated_counts else 1
    cold_candidates = [int(u) for u in df_u["user_id"].tolist() if int(u) not in rated_counts]
    sample_users = [("ACTIVE", active_uid)]
    if cold_candidates:
        sample_users.append(("COLD-START", cold_candidates[0]))

    print(f"\n=== 3. PERBANDINGAN TOP-{top_n} ANTAR 5 METODE ===")
    for tag, uid in sample_users:
        hyb = hybrid_engine.recommend_hybrid(user_id=uid, top_n=top_n, k=3)
        cbf = recommender_engine.recommend_for_user(user_id=uid, top_n=top_n)
        demo = demographic_engine.recommend_for_user(user_id=uid, top_n=top_n)
        icf = collaborative_engine.recommend_item_based(user_id=uid, top_n=top_n)
        ucf = collaborative_engine.recommend_user_based(user_id=uid, top_n=top_n, k=3)

        print(
            f"\n[{tag}] User ID {uid} | mode={hyb['profile_mode']} "
            f"| ratings={hyb['rating_count']} | weights={hyb['weights_used']}"
        )
        methods = {
            "Hybrid": [r["nama_wisata"] for r in hyb["recommendations"]],
            "CBF": [r["nama_wisata"] for r in cbf],
            "Demographic": [r["nama_wisata"] for r in demo],
            "Item-CF": [r["nama_wisata"] for r in icf],
            "User-CF (k=3)": [r["nama_wisata"] for r in ucf],
        }
        for name, items in methods.items():
            joined = ", ".join(items) if items else "(kosong)"
            print(f"  - {name:<14}: {joined}")

        # Irisan (overlap) metode tunggal terhadap Top-N Hybrid
        hyb_set = set(methods["Hybrid"])
        if hyb_set:
            overlaps = {
                name: f"{len(hyb_set & set(items))}/{len(hyb_set)}"
                for name, items in methods.items()
                if name != "Hybrid"
            }
            print(f"  -> Overlap dgn Hybrid: {overlaps}")


def main():
    df_u, df_w, df_i = load_tables()
    n_u, n_w, n_r = len(df_u), len(df_w), len(df_i)
    total_cells = n_u * n_w
    density = (n_r / total_cells * 100.0) if total_cells > 0 else 0.0
    sparsity = 100.0 - density
    counts_per_user = df_i.groupby("user_id").size()

    print("=== 1. RINGKASAN DATASET & SPARSITY ===")
    print(f"Users            : {n_u}")
    print(f"Destinasi Wisata : {n_w}")
    print(f"Total Rating     : {n_r} / {total_cells} sel")
    print(f"Density          : {density:.2f}%")
    print(f"Sparsity         : {sparsity:.2f}%")
    print(f"User dgn rating  : {len(counts_per_user)} (min={counts_per_user.min()}, median={counts_per_user.median():.1f}, max={counts_per_user.max()})")
    print(f"User cold-start  : {n_u - len(counts_per_user)}")
    print(f"Rata-rata rating : {df_i['rating'].mean():.2f} (std={df_i['rating'].std():.2f})")

    evaluate_loocv(df_w, df_i, k_values=(2, 3, 5))
    compare_top_n(df_u, df_w, df_i, top_n=6)


if __name__ == "__main__":
    main()