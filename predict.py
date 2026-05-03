#!/usr/bin/env python3
# predict.py
# Usage:
#   python3 predict.py '{"features": {"f1": 1.2, "f2": 3.4, ...}, "ground_truth": 2.5}'
# Outputs JSON to stdout: {"success":true,"prediction":..., "metrics": {...}}

import sys
import json
import os
import traceback

MODEL_PATH = "/var/www/models/smart_flood_model.pkl"  # <-- change to your server path

def main():
    try:
        if len(sys.argv) < 2:
            print(json.dumps({"success": False, "error": "No input provided"}))
            return

        payload_json = sys.argv[1]
        payload = json.loads(payload_json)

        features = payload.get("features")
        if features is None:
            print(json.dumps({"success": False, "error": "No 'features' object in payload"}))
            return

        # Convert features dict to list in deterministic order:
        # If your model expects a specific column order, set it here:
        # e.g. feature_order = ["sensor1", "sensor2", "temperature", ...]
        feature_order = payload.get("feature_order")  # optional: pass explicit order
        if feature_order:
            X = [[float(features.get(k, 0)) for k in feature_order]]
        else:
            # fallback: use sorted keys (must match how you trained model)
            keys = sorted(features.keys())
            X = [[float(features[k]) for k in keys]]

        # load model
        import pickle
        with open(MODEL_PATH, "rb") as f:
            model = pickle.load(f)

        # make prediction
        import numpy as np
        X_np = np.array(X)
        pred = model.predict(X_np)
        # if prediction returns array-like
        prediction = float(pred[0]) if hasattr(pred, "__len__") else float(pred)

        result = {"success": True, "prediction": prediction}

        # If ground truth provided, compute simple metrics (regression)
        if "ground_truth" in payload:
            y_true = float(payload["ground_truth"])
            # compute absolute error and rmse (single sample -> abs error == rmse)
            abs_error = abs(prediction - y_true)
            result["metrics"] = {
                "abs_error": abs_error
            }

        # Optionally include used_feature_order for debug
        if not feature_order:
            result["used_features"] = keys

        print(json.dumps(result))
    except Exception as e:
        tb = traceback.format_exc()
        print(json.dumps({"success": False, "error": str(e), "traceback": tb}))

if __name__ == "__main__":
    main()
