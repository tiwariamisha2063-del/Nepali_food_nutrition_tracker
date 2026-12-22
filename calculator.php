
<?php
require_once __DIR__ . '/includes/db.php';

// Get all food items
$stmt = $pdo->query(
    "SELECT id, food_name, category FROM foods ORDER BY food_name"
);
$foods = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get food categories
$stmt = $pdo->query(
    "SELECT DISTINCT category
     FROM foods
     WHERE category IS NOT NULL AND category != ''
     ORDER BY category"
);
$categories = $stmt->fetchAll(PDO::FETCH_COLUMN);

// Initialize variables
$selectedFood = null;
$servings = [];
$selectedServing = null;
$nutrition = null;
$totalGrams = 0;

$selectedCategory = $_GET['category'] ?? '';

$quantity = isset($_GET['quantity']) ? (float) $_GET['quantity'] : 0;

$customGrams = (
    isset($_GET['custom_grams']) &&
    $_GET['custom_grams'] !== ''
)
    ? (float) $_GET['custom_grams']
    : null;

$usingCustomGrams = $customGrams !== null && $customGrams > 0;

// Get selected food
if (isset($_GET['food']) && $_GET['food'] !== '') {
    $foodId = (int) $_GET['food'];

    $stmt = $pdo->prepare(
        "SELECT * FROM foods WHERE id = ?"
    );
    $stmt->execute([$foodId]);
    $selectedFood = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Get serving options
if ($selectedFood) {
    $stmt = $pdo->prepare(
        "SELECT * FROM food_servings
         WHERE food_id = ?
         ORDER BY is_default DESC, serving_grams ASC"
    );
    $stmt->execute([$selectedFood['id']]);
    $servings = $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Get selected serving
if (
    $selectedFood &&
    isset($_GET['serving']) &&
    $_GET['serving'] !== '' &&
    $_GET['serving'] !== '0'
) {
    $servingId = (int) $_GET['serving'];

    $stmt = $pdo->prepare(
        "SELECT * FROM food_servings
         WHERE id = ? AND food_id = ?"
    );
    $stmt->execute([$servingId, $selectedFood['id']]);
    $selectedServing = $stmt->fetch(PDO::FETCH_ASSOC);
}

// Calculate nutrition
if (
    $selectedFood &&
    (
        $usingCustomGrams ||
        ($selectedServing && $quantity > 0)
    )
) {
    if ($usingCustomGrams) {
        $totalGrams = $customGrams;
    } else {
        $totalGrams = $selectedServing['serving_grams'] * $quantity;
    }

    $nutrition = [];

    foreach (['calories', 'protein', 'carbohydrates', 'fat'] as $nutrient) {
        $nutrition[$nutrient] = $selectedFood[$nutrient] !== null
            ? $selectedFood[$nutrient] * $totalGrams / 100
            : null;
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nutrition Calculator</title>
    <link rel="stylesheet" href="css/style.css">
</head>

<body class="calculator-page nutrition-calculator-page">

<main class="calculator-container">

    <!-- Page Heading -->
    <section class="calculator-heading diary-page-heading">

        <div class="diary-page-heading-content">
            <p class="calculator-eyebrow">NEPALESE FOOD NUTRITION TRACKER</p>
            <h1>Nutrition Calculator</h1>
            <p>Calculate the nutritional value of your everyday meals.</p>
        </div>

        <a href="dashboard.php" class="diary-dashboard-link">
            ← Back to Dashboard
        </a>

    </section>

    <!-- Calculator Form -->
    <section class="calculator-card">

        <h2>Select Your Food</h2>

        <p class="calculator-description">
            Search for a food item or browse by category.
        </p>

        <form method="GET" action="" class="calculator-form" id="calculatorForm">

            <!-- Food Search -->
            <div class="calculator-field">
                <label for="foodSearch">Search Food</label>

                <input
                    type="text"
                    id="foodSearch"
                    placeholder="Example: rice, dal, mango..."
                    autocomplete="off"
                    value="<?php echo $selectedFood
                        ? htmlspecialchars($selectedFood['food_name'])
                        : ''; ?>"
                >

                <div id="foodSearchResults" class="food-search-results"></div>

                <input
                    type="hidden"
                    name="food"
                    id="food"
                    value="<?php echo $selectedFood
                        ? (int) $selectedFood['id']
                        : ''; ?>"
                >
            </div>

            <!-- Category Filter -->
            <div class="calculator-field">
                <label for="categoryFilter">Food Category</label>

                <select id="categoryFilter" name="category">

                    <option value="">All Categories</option>

                    <?php foreach ($categories as $category): ?>
                        <option
                            value="<?php echo htmlspecialchars($category, ENT_QUOTES, 'UTF-8'); ?>"
                            <?php echo $selectedCategory === $category ? 'selected' : ''; ?>
                        >
                            <?php echo htmlspecialchars($category); ?>
                        </option>
                    <?php endforeach; ?>

                </select>
            </div>

            <?php if ($selectedFood): ?>

                <!-- Predefined Serving Selection -->
                <div class="calculator-field">
                    <label for="serving">Choose Serving Size</label>

                    <select id="serving" name="serving">
                        <option value="0" <?php echo !$selectedServing ? 'selected' : ''; ?>>
                            -- Select serving size --
                        </option>

                        <?php foreach ($servings as $serving): ?>
                            <option
                                value="<?php echo $serving['id']; ?>"
                                <?php echo ($selectedServing && $selectedServing['id'] == $serving['id']) ? 'selected' : ''; ?>
                            >
                                <?php echo htmlspecialchars($serving['serving_name']); ?>
                                (<?php echo $serving['serving_grams']; ?> g)
                            </option>
                        <?php endforeach; ?>

                    </select>
                </div>

                <!-- Custom Quantity -->
                <div class="calculator-field">
                    <label for="custom_grams">Custom Entry (grams)</label>

                    <input
                        type="number"
                        id="custom_grams"
                        name="custom_grams"
                        min="0.1"
                        step="0.1"
                        placeholder="Example: 150"
                        value="<?php echo $customGrams !== null
                            ? htmlspecialchars((string) $customGrams)
                            : ''; ?>"
                    >

                    <small>
                        Enter your food quantity directly in grams instead of choosing a serving.
                    </small>
                </div>

                <!-- Number of Servings -->
                <div class="calculator-field">
                    <label for="quantity">Number of Servings</label>

                    <input
                        type="number"
                        id="quantity"
                        name="quantity"
                        min="0.1"
                        step="0.1"
                        value="<?php echo htmlspecialchars((string) $quantity); ?>"
                    >
                </div>

                <button type="submit" class="calculator-button">
                    Calculate Nutrition
                </button>

            <?php endif; ?>

        </form>

    </section>

    <!-- Nutrition Results -->
    <?php if ($nutrition !== null): ?>

        <section class="nutrition-results">

            <div class="results-heading">
                <div>
                    <p class="calculator-eyebrow">YOUR FOOD ANALYSIS</p>
                    <h2>Nutrition Results</h2>
                </div>

                <span class="results-quantity">
                    <?php echo round($totalGrams, 2); ?> g
                </span>
            </div>

            <div class="food-summary">

                <p>
                    <strong>Food:</strong>
                    <?php echo htmlspecialchars($selectedFood['food_name']); ?>
                </p>

                <p>
                    <strong>Serving:</strong>
                    <?php echo $usingCustomGrams
                        ? 'Custom quantity'
                        : htmlspecialchars($selectedServing['serving_name']); ?>
                </p>

                <p>
                    <strong>Total Quantity:</strong>
                    <?php echo round($totalGrams, 2); ?> g
                </p>

            </div>

            <!-- Nutritional Values -->
            <div class="nutrition-grid">

                <div class="nutrient-card calories-card">
                    <span>Calories</span>
                    <strong>
                        <?php echo $nutrition['calories'] !== null
                            ? round($nutrition['calories'], 2)
                            : 'N/A'; ?>
                    </strong>
                    <small>kcal</small>
                </div>

                <div class="nutrient-card">
                    <span>Protein</span>
                    <strong>
                        <?php echo $nutrition['protein'] !== null
                            ? round($nutrition['protein'], 2)
                            : 'N/A'; ?>
                    </strong>
                    <small>grams</small>
                </div>

                <div class="nutrient-card">
                    <span>Carbohydrates</span>
                    <strong>
                        <?php echo $nutrition['carbohydrates'] !== null
                            ? round($nutrition['carbohydrates'], 2)
                            : 'N/A'; ?>
                    </strong>
                    <small>grams</small>
                </div>

                <div class="nutrient-card">
                    <span>Fat</span>
                    <strong>
                        <?php echo $nutrition['fat'] !== null
                            ? round($nutrition['fat'], 2)
                            : 'N/A'; ?>
                    </strong>
                    <small>grams</small>
                </div>

            </div>

            <!-- Nutrition Data Source -->
            <div class="nutrition-source">
                <p>
                    <strong>Nutrition Data Source:</strong>
                    <?php echo htmlspecialchars(
                        $selectedFood['source_name'] ?? 'Not specified'
                    ); ?>
                </p>

                <?php if (!empty($selectedFood['source_url'])): ?>
                    <a
                        href="<?php echo htmlspecialchars(
                            $selectedFood['source_url'],
                            ENT_QUOTES,
                            'UTF-8'
                        ); ?>"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        View Original Food Composition Table (PDF)
                    </a>
                <?php endif; ?>
            </div>

        </section>

    <?php endif; ?>

</main>

<!-- Food Search Functionality -->
<script>
const foods = <?php
    echo json_encode(
        $foods,
        JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP
    );
?>;

const foodSearch = document.getElementById('foodSearch');
const categoryFilter = document.getElementById('categoryFilter');
const foodInput = document.getElementById('food');
const resultsContainer = document.getElementById('foodSearchResults');
const calculatorForm = document.getElementById('calculatorForm');

function filterFoods() {

    const searchValue = foodSearch.value.toLowerCase().trim();
    const selectedCategory = categoryFilter.value;

    resultsContainer.innerHTML = '';

    if (searchValue === '' && selectedCategory === '') {
        return;
    }

    const matchingFoods = foods.filter(food => {

        const matchesSearch = food.food_name
            .toLowerCase()
            .includes(searchValue);

        const matchesCategory =
            selectedCategory === '' ||
            food.category === selectedCategory;

        return matchesSearch && matchesCategory;
    });

    if (matchingFoods.length === 0) {

        const message = document.createElement('p');
        message.className = 'food-no-results';
        message.textContent = 'No matching food found.';
        resultsContainer.appendChild(message);

        if (searchValue !== '') {

            const suggestionLink = document.createElement('a');

            suggestionLink.className = 'suggest-food-link';
            suggestionLink.textContent = 'Suggest This Food';

            suggestionLink.href =
                'suggest_food.php?food_name=' +
                encodeURIComponent(foodSearch.value.trim());

            resultsContainer.appendChild(suggestionLink);
        }

        return;
    }

    matchingFoods.forEach(food => {

        const button = document.createElement('button');

        button.type = 'button';
        button.className = 'food-search-option';
        button.textContent = food.food_name;

        if (food.category) {
            const category = document.createElement('small');
            category.textContent = food.category;
            button.appendChild(category);
        }

        button.addEventListener('click', function () {

            foodInput.value = food.id;
            foodSearch.value = food.food_name;

            calculatorForm.submit();
        });

        resultsContainer.appendChild(button);
    });
}

foodSearch.addEventListener('input', filterFoods);
categoryFilter.addEventListener('change', filterFoods);

filterFoods();

if (window.location.search !== '') {
    window.history.replaceState(
        {},
        document.title,
        window.location.pathname
    );
}
</script>

</body>
</html>
