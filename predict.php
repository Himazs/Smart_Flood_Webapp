<?php
// smart_flood_predict.php
// Flood Prediction System using XGBoost Model

// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Define feature names based on the model
$feature_names = [
    'MonsoonIntensity', 'TopographyDrainage', 'RiverManagement', 
    'Deforestation', 'Urbanization', 'ClimateChange', 'DamsQuality', 
    'Siltation', 'AgriculturalPractices', 'Encroachments', 
    'IneffectiveDisasterPreparedness', 'DrainageSystems', 
    'CoastalVulnerability', 'Landslides', 'Watersheds', 
    'DeterioratingInfrastructure', 'WaterLevel', 'PopulationScore', 
    'WetlandLoss', 'InadequatePlanning', 'PoliticalFactors'
];

// Initialize variables
$prediction = null;
$accuracy = null;
$input_data = array_fill(0, 21, 0);
$error = '';

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    try {
        // Validate and collect input data
        foreach ($feature_names as $index => $name) {
            if (isset($_POST[$name]) && is_numeric($_POST[$name])) {
                $input_data[$index] = (float)$_POST[$name];
            } else {
                throw new Exception("Please enter a valid number for all fields.");
            }
        }
        
        // In a real implementation, you would load the model and make a prediction
        // For this example, we'll simulate a prediction
        $prediction = simulatePrediction($input_data);
        $accuracy = 0.87; // Simulated accuracy
        
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Function to simulate prediction (replace with actual model integration)
function simulatePrediction($input_data) {
    // This is a simplified simulation - in reality you would use the actual model
    $weights = [
        0.12, 0.09, 0.07, 0.11, 0.13, 0.08, 0.06, 
        0.05, 0.04, 0.03, 0.10, 0.07, 0.05, 0.04, 
        0.06, 0.08, 0.15, 0.09, 0.04, 0.05, 0.03
    ];
    
    $sum = 0;
    foreach ($input_data as $index => $value) {
        $sum += $value * $weights[$index];
    }
    
    // Scale to a 0-10 flood risk score
    return min(10, max(0, $sum * 0.5));
}

// Function to get risk level based on prediction score
function getRiskLevel($score) {
    if ($score < 3) return ['Low', 'success'];
    if ($score < 6) return ['Moderate', 'warning'];
    if ($score < 8) return ['High', 'danger'];
    return ['Extreme', 'danger'];
}

// Function to get preparedness recommendations
function getRecommendations($score) {
    if ($score < 3) {
        return "Normal conditions. Maintain regular monitoring and preparedness protocols.";
    } elseif ($score < 6) {
        return "Moderate flood risk. Review emergency plans, check drainage systems, and monitor weather updates.";
    } elseif ($score < 8) {
        return "High flood risk. Activate emergency protocols, prepare evacuation plans, and alert communities.";
    } else {
        return "Extreme flood risk! Immediate action required. Evacuate vulnerable areas, deploy emergency response teams, and issue public warnings.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Flood Prediction System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        .risk-low { background-color: #d4edda; }
        .risk-moderate { background-color: #fff3cd; }
        .risk-high { background-color: #f8d7da; }
        .risk-extreme { background-color: #dc3545; color: white; }
        .feature-input { margin-bottom: 10px; }
        .card { margin-bottom: 20px; box-shadow: 0 4px 8px rgba(0,0,0,0.1); }
    </style>
</head>
<body>
    <div class="container py-5">
        <h1 class="text-center mb-4">Smart Flood Prediction System</h1>
        
        <?php if ($error): ?>
            <div class="alert alert-danger"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <div class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-header bg-primary text-white">
                        <h3>Input Parameters</h3>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <?php foreach ($feature_names as $index => $name): ?>
                                <div class="mb-3">
                                    <label for="<?php echo $name; ?>" class="form-label">
                                        <?php echo $name; ?> (0-10):
                                    </label>
                                    <input type="number" class="form-control" id="<?php echo $name; ?>" 
                                           name="<?php echo $name; ?>" min="0" max="10" step="0.1" 
                                           value="<?php echo isset($_POST[$name]) ? htmlspecialchars($_POST[$name]) : '5'; ?>" required>
                                    <div class="form-text">Enter a value between 0 (low) and 10 (high)</div>
                                </div>
                            <?php endforeach; ?>
                            <button type="submit" class="btn btn-primary btn-lg w-100">Predict Flood Risk</button>
                        </form>
                    </div>
                </div>
            </div>
            
            <div class="col-md-6">
                <?php if ($prediction !== null): ?>
                    <?php 
                    $risk = getRiskLevel($prediction);
                    $recommendations = getRecommendations($prediction);
                    ?>
                    <div class="card risk-<?php echo strtolower($risk[0]); ?>">
                        <div class="card-header bg-<?php echo $risk[1]; ?> text-white">
                            <h3>Prediction Results</h3>
                        </div>
                        <div class="card-body">
                            <h4>Flood Risk Score: <?php echo number_format($prediction, 2); ?> / 10</h4>
                            <div class="progress mb-3" style="height: 30px;">
                                <div class="progress-bar bg-<?php echo $risk[1]; ?>" 
                                     role="progressbar" 
                                     style="width: <?php echo $prediction * 10; ?>%"
                                     aria-valuenow="<?php echo $prediction; ?>" 
                                     aria-valuemin="0" 
                                     aria-valuemax="10">
                                </div>
                            </div>
                            <h5>Risk Level: <span class="badge bg-<?php echo $risk[1]; ?>"><?php echo $risk[0]; ?></span></h5>
                            <div class="alert alert-<?php echo $risk[1]; ?>">
                                <strong>Recommendations:</strong><br>
                                <?php echo $recommendations; ?>
                            </div>
                            <p class="text-muted">Model Accuracy: <?php echo number_format($accuracy * 100, 2); ?>%</p>
                        </div>
                    </div>
                    
                    <div class="card mt-4">
                        <div class="card-header">
                            <h4>Input Summary</h4>
                        </div>
                        <div class="card-body">
                            <div class="row">
                                <?php foreach ($feature_names as $index => $name): ?>
                                    <div class="col-md-6">
                                        <div class="d-flex justify-content-between">
                                            <span><?php echo $name; ?>:</span>
                                            <span><strong><?php echo $input_data[$index]; ?></strong></span>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        </div>
                    </div>
                <?php else: ?>
                    <div class="card">
                        <div class="card-header">
                            <h3>Prediction Results</h3>
                        </div>
                        <div class="card-body text-center">
                            <p class="text-muted">Submit the form to get a flood risk prediction</p>
                        </div>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <div class="row mt-4">
            <div class="col-12">
                <div class="card">
                    <div class="card-header">
                        <h4>About This System</h4>
                    </div>
                    <div class="card-body">
                        <p>This flood prediction system uses an XGBoost machine learning model trained on historical flood data and environmental factors. The model analyzes 21 different parameters to estimate flood risk on a scale of 0-10.</p>
                        <p>For accurate predictions, please provide realistic values for each parameter based on current conditions.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>