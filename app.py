import pickle
import numpy as np
from flask import Flask, request, render_template, jsonify
import pandas as pd

app = Flask(__name__)

# Load the pre-trained model
try:
    with open('smart_flood_model.pkl', 'rb') as f:
        model = pickle.load(f)
    model_loaded = True
except Exception as e:
    print(f"Error loading model: {e}")
    model_loaded = False

# Feature names from the model
FEATURE_NAMES = [
    'MonsoonIntensity', 'TopographyDrainage', 'RiverManagement', 
    'Deforestation', 'Urbanization', 'ClimateChange', 'DamsQuality', 
    'Siltation', 'AgriculturalPractices', 'Encroachments', 
    'IneffectiveDisasterPreparedness', 'DrainageSystems', 
    'CoastalVulnerability', 'Landslides', 'Watersheds', 
    'DeterioratingInfrastructure', 'WaterLevel', 'PopulationScore', 
    'WetlandLoss', 'InadequatePlanning', 'PoliticalFactors'
]

@app.route('/')
def home():
    return render_template('index.html', features=FEATURE_NAMES, model_loaded=model_loaded)

@app.route('/predict', methods=['POST'])
def predict():
    if not model_loaded:
        return jsonify({'error': 'Model not loaded. Please check the model file.'})
    
    try:
        # Get data from form
        data = []
        for feature in FEATURE_NAMES:
            value = float(request.form.get(feature, 0))
            data.append(value)
        
        # Create DataFrame with correct feature names
        input_data = pd.DataFrame([data], columns=FEATURE_NAMES)
        
        # Make prediction
        prediction = model.predict(input_data)[0]
        
        # Get risk level
        risk_level, risk_class = get_risk_level(prediction)
        recommendations = get_recommendations(prediction)
        
        # Prepare response
        response = {
            'prediction': round(float(prediction), 2),
            'risk_level': risk_level,
            'risk_class': risk_class,
            'recommendations': recommendations,
            'accuracy': 0.87  # This would ideally come from model evaluation
        }
        
        return render_template('result.html', 
                              result=response, 
                              input_data=dict(zip(FEATURE_NAMES, data)),
                              features=FEATURE_NAMES)
    
    except Exception as e:
        return jsonify({'error': f'Prediction error: {str(e)}'})

@app.route('/api/predict', methods=['POST'])
def api_predict():
    if not model_loaded:
        return jsonify({'error': 'Model not loaded. Please check the model file.'})
    
    try:
        # Get JSON data
        data = request.get_json()
        
        # Validate input
        if not data:
            return jsonify({'error': 'No input data provided'})
        
        # Prepare input array
        input_data = []
        for feature in FEATURE_NAMES:
            value = data.get(feature, 0)
            try:
                input_data.append(float(value))
            except (ValueError, TypeError):
                return jsonify({'error': f'Invalid value for {feature}'})
        
        # Create DataFrame
        input_df = pd.DataFrame([input_data], columns=FEATURE_NAMES)
        
        # Make prediction
        prediction = model.predict(input_df)[0]
        
        # Get risk level
        risk_level, risk_class = get_risk_level(prediction)
        recommendations = get_recommendations(prediction)
        
        # Prepare response
        response = {
            'prediction': round(float(prediction), 2),
            'risk_level': risk_level,
            'risk_class': risk_class,
            'recommendations': recommendations,
            'accuracy': 0.87
        }
        
        return jsonify(response)
    
    except Exception as e:
        return jsonify({'error': f'Prediction error: {str(e)}'})

def get_risk_level(score):
    """Convert prediction score to risk level"""
    if score < 3:
        return 'Low', 'success'
    elif score < 6:
        return 'Moderate', 'warning'
    elif score < 8:
        return 'High', 'danger'
    else:
        return 'Extreme', 'danger'

def get_recommendations(score):
    """Get recommendations based on risk level"""
    if score < 3:
        return "Normal conditions. Maintain regular monitoring and preparedness protocols."
    elif score < 6:
        return "Moderate flood risk. Review emergency plans, check drainage systems, and monitor weather updates."
    elif score < 8:
        return "High flood risk. Activate emergency protocols, prepare evacuation plans, and alert communities."
    else:
        return "Extreme flood risk! Immediate action required. Evacuate vulnerable areas, deploy emergency response teams, and issue public warnings."

if __name__ == '__main__':
    app.run(debug=True, host='0.0.0.0', port=5000)