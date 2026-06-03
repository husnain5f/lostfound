<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

$mysqli = new mysqli("sql206.infinityfree.com", "if0_42058399", "uuWd5aRGpG5", "if0_42058399_lostfounddb");
if ($mysqli->connect_error) {
    die("Database Connection Failed");
}

$login_error = "";

if (isset($_POST['login_admin'])) {
    $u = $mysqli->real_escape_string($_POST['username']);
    $p = md5($_POST['password']);

    $res = $mysqli->query("SELECT * FROM admin WHERE username='$u' AND password='$p'");

    if ($res && $res->num_rows > 0) {
        $_SESSION['admin'] = $u;
        header("Location: index.php");
        exit();
    } else {
        $login_error = "Invalid Credentials";
    }
}

if (isset($_GET['logout'])) {
    session_destroy();
    header("Location: index.php");
    exit();
}

if (isset($_GET['match_id']) && isset($_SESSION['admin'])) {
    $id = intval($_GET['match_id']);
    $mysqli->query("UPDATE items SET status='matched' WHERE id=$id");
    header("Location: index.php?view=listings");
    exit();
}

if (isset($_POST['submit_item'])) {
    $name = $mysqli->real_escape_string($_POST['item_name']);
    $desc = $mysqli->real_escape_string($_POST['description']);
    $stat = $mysqli->real_escape_string($_POST['status']);
    $loc  = $mysqli->real_escape_string($_POST['location']);
    $date = $mysqli->real_escape_string($_POST['date_reported']);

    $reporter_name = $mysqli->real_escape_string($_POST['reporter_name']);
    $reporter_phone = $mysqli->real_escape_string($_POST['reporter_phone']);
    $reporter_email = $mysqli->real_escape_string($_POST['reporter_email']);

    $photo = "";

    if (!empty($_FILES['photo']['name'])) {
        $photo = time() . "_" . basename($_FILES['photo']['name']);

        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }

        move_uploaded_file($_FILES['photo']['tmp_name'], "uploads/" . $photo);
    }

    $mysqli->query("INSERT INTO items 
    (item_name, description, status, date_reported, location, photo, reporter_name, reporter_phone, reporter_email) 
    VALUES 
    ('$name', '$desc', '$stat', '$date', '$loc', '$photo', '$reporter_name', '$reporter_phone', '$reporter_email')");

    // EMAIL NOTIFICATION TO ADMIN
    $admin_email = "muhammadarshad79799@gmail.com";

    $subject = "New Lost & Found Report Submitted";

    $message = "
New report has been submitted on your Lost & Found system.

Item Name: $name
Status: $stat
Description: $desc
Location: $loc
Date: $date

Reporter Name: $reporter_name
Reporter Phone: $reporter_phone
Reporter Email: $reporter_email

Please login to admin panel to manage this report.
";

    $headers = "From: Lost and Found System <no-reply@lostfound.com>";

    @mail($admin_email, $subject, $message, $headers);

    header("Location: index.php?view=listings");
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lost and Found Item | Management System</title>

    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@300;400;600;800&display=swap" rel="stylesheet">
    <script src="https://unpkg.com/lucide@latest"></script>
    <link rel="stylesheet" href="style.css">
</head>

<body>

<nav class="navbar">
    <div class="nav-container">

        <div class="logo">
            <i data-lucide="search"></i> Lost and Found Item
        </div>

        <div class="nav-links">
            <a href="index.php" class="nav-item <?php echo !isset($_GET['view']) ? 'active' : ''; ?>">Home</a>
            <a href="?view=listings" class="nav-item <?php echo (isset($_GET['view']) && $_GET['view'] == 'listings') ? 'active' : ''; ?>">Dashboard</a>
            <a href="?view=report" class="nav-btn-primary">Report Item</a>
        </div>

        <div class="nav-auth">
            <?php if(isset($_SESSION['admin'])): ?>
                <a href="admin.php" class="login-btn">Admin Panel</a>
                <a href="?logout=1" class="signup-btn">Logout</a>
            <?php else: ?>
                <button onclick="document.getElementById('loginModal').style.display='flex'" class="login-btn">Admin Login</button>
            <?php endif; ?>
        </div>

    </div>
</nav>

<div id="loginModal" class="modal" style="display: <?php echo $login_error ? 'flex' : 'none'; ?>;">
    <div class="modal-content glass-form">
        <span class="close" onclick="document.getElementById('loginModal').style.display='none'">&times;</span>

        <h2>Staff Login</h2>

        <?php if($login_error) echo "<p class='error-text'>$login_error</p>"; ?>

        <form method="POST">
            <input type="text" name="username" placeholder="Username" required>
            <input type="password" name="password" placeholder="Password" required>

            <button type="submit" name="login_admin" class="cta-primary" style="width:100%">
                Access Dashboard
            </button>
        </form>
    </div>
</div>

<?php if(!isset($_GET['view'])): ?>

<header class="hero">
    <div class="hero-content">

        <div class="trust-badge">
            University of Agriculture Faisalabad
        </div>

        <h1>Smart <span class="text-blue">Lost & Found</span> System</h1>

        <p>The most efficient way to track and recover missing items on campus. Secure, fast, and reliable.</p>

        <div class="hero-box-line">

            <div class="glass-box">
                <i data-lucide="plus-circle"></i>
                <h4>Easy Reporting</h4>
                <p>Submit details in seconds.</p>
            </div>

            <div class="glass-box highlight">
                <i data-lucide="shield-check"></i>
                <h4>Verified Recovery</h4>
                <p>Secure item handovers.</p>
            </div>

            <div class="glass-box">
                <i data-lucide="clock"></i>
                <h4>24/7 Access</h4>
                <p>Track status anytime.</p>
            </div>

        </div>

        <div class="hero-btns">
            <a href="?view=report" class="cta-primary">Post a Report</a>
            <a href="?view=listings" class="cta-secondary">Search Dashboard</a>
        </div>

    </div>
</header>

<?php endif; ?>

<?php if(isset($_GET['view']) && $_GET['view'] == 'listings'): ?>

<section class="container">

    <div class="section-header">
        <h2>System Dashboard</h2>
        <p>Global overview of all reported assets.</p>
    </div>

    <?php
        $total = $mysqli->query("SELECT id FROM items")->num_rows;
        $lost = $mysqli->query("SELECT id FROM items WHERE status='lost'")->num_rows;
        $matched = $mysqli->query("SELECT id FROM items WHERE status='matched'")->num_rows;
    ?>

    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-icon blue"><i data-lucide="layers"></i></div>
            <div class="stat-info">
                <h3><?php echo $total; ?></h3>
                <p>Total Items</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon red"><i data-lucide="help-circle"></i></div>
            <div class="stat-info">
                <h3><?php echo $lost; ?></h3>
                <p>Still Missing</p>
            </div>
        </div>

        <div class="stat-card">
            <div class="stat-icon green"><i data-lucide="check-circle"></i></div>
            <div class="stat-info">
                <h3><?php echo $matched; ?></h3>
                <p>Recovered</p>
            </div>
        </div>

    </div>

    <div class="search-bar-container">
        <i data-lucide="search"></i>
        <input type="text" id="dbSearch" placeholder="Filter by name, location or description..." onkeyup="filterItems()">
    </div>

    <div class="items-grid" id="itemsGrid">

        <?php
        $res = $mysqli->query("SELECT * FROM items ORDER BY id DESC");

        while($row = $res->fetch_assoc()):
            $isSolved = ($row['status'] == 'matched');
            $photoPath = !empty($row['photo']) ? "uploads/" . $row['photo'] : "https://via.placeholder.com/400x300?text=No+Photo";
        ?>

        <div class="item-card <?php echo $isSolved ? 'solved' : ''; ?>"
            onclick="openItemModal(this)"
            data-content="<?php echo strtolower(htmlspecialchars($row['item_name'] . ' ' . $row['location'] . ' ' . $row['description'], ENT_QUOTES)); ?>"
            data-name="<?php echo htmlspecialchars($row['item_name'], ENT_QUOTES); ?>"
            data-desc="<?php echo htmlspecialchars($row['description'], ENT_QUOTES); ?>"
            data-location="<?php echo htmlspecialchars($row['location'], ENT_QUOTES); ?>"
            data-date="<?php echo htmlspecialchars($row['date_reported'], ENT_QUOTES); ?>"
            data-status="<?php echo htmlspecialchars($row['status'], ENT_QUOTES); ?>"
            data-reporter="<?php echo htmlspecialchars($row['reporter_name'] ?? 'Not provided', ENT_QUOTES); ?>"
            data-phone="<?php echo htmlspecialchars($row['reporter_phone'] ?? 'Not provided', ENT_QUOTES); ?>"
            data-email="<?php echo htmlspecialchars($row['reporter_email'] ?? 'Not provided', ENT_QUOTES); ?>"
            data-photo="<?php echo htmlspecialchars($photoPath, ENT_QUOTES); ?>">

            <div class="card-img">
                <img src="<?php echo $photoPath; ?>" onerror="this.src='https://via.placeholder.com/400x300?text=No+Photo'">
                <span class="badge <?php echo $row['status']; ?>"><?php echo strtoupper($row['status']); ?></span>
            </div>

            <div class="item-info">
                <h4><?php echo htmlspecialchars($row['item_name']); ?></h4>
                <p><i data-lucide="map-pin"></i> <?php echo htmlspecialchars($row['location']); ?></p>
                <p><i data-lucide="calendar"></i> <?php echo htmlspecialchars($row['date_reported']); ?></p>

                <?php if(isset($_SESSION['admin']) && !$isSolved): ?>
                    <a href="?match_id=<?php echo $row['id']; ?>" class="resolve-btn" onclick="event.stopPropagation();">
                        Mark as Recovered
                    </a>
                <?php endif; ?>
            </div>

        </div>

        <?php endwhile; ?>

    </div>

</section>

<script>
function filterItems() {
    let input = document.getElementById('dbSearch').value.toLowerCase();
    let cards = document.getElementsByClassName('item-card');

    for (let i = 0; i < cards.length; i++) {
        let content = cards[i].getAttribute('data-content');
        cards[i].style.display = content.includes(input) ? "" : "none";
    }
}
</script>

<?php endif; ?>

<?php if(isset($_GET['view']) && $_GET['view'] == 'report'): ?>

<section class="container form-section">
    <div class="glass-form">

        <h2>New Entry</h2>

        <form method="POST" enctype="multipart/form-data">

            <select name="status">
                <option value="lost">Lost Item</option>
                <option value="found">Found Item</option>
            </select>

            <input type="text" name="item_name" placeholder="What is the item?" required>

            <textarea name="description" placeholder="Provide details (color, size, unique marks)"></textarea>

            <input type="text" name="location" placeholder="Where? (e.g. CS Dept, Hostel 7)">

            <input type="date" name="date_reported" required value="<?php echo date('Y-m-d'); ?>">

            <input type="text" name="reporter_name" placeholder="Your Full Name" required>

            <input type="text" name="reporter_phone" placeholder="Phone Number / WhatsApp" required>

            <input type="email" name="reporter_email" placeholder="Email Address">

            <input type="file" name="photo">

            <button type="submit" name="submit_item" class="cta-primary" style="width:100%">
                Submit to Database
            </button>

        </form>

    </div>
</section>

<?php endif; ?>

<footer class="husnain-footer">
    <div class="footer-inner">

        <div class="footer-left">
            <p>Developed by <span class="highlight">Husnain</span></p>
        </div>

        <div class="footer-right">
            <p>© 2026 University of Agriculture Faisalabad</p>
        </div>

    </div>
</footer>

<div id="itemModal" class="modal">
    <div class="modal-content">
        <span class="close-modal" onclick="closeItemModal()">&times;</span>

        <img id="modalPhoto" src="" class="modal-image">

        <h2 id="modalTitle"></h2>

        <p><strong>Description:</strong> <span id="modalDesc"></span></p>
        <p><strong>Location:</strong> <span id="modalLocation"></span></p>
        <p><strong>Date:</strong> <span id="modalDate"></span></p>
        <p><strong>Status:</strong> <span id="modalStatus"></span></p>

        <hr style="margin:20px 0; border-color: rgba(255,255,255,0.1);">

        <h3>Reporter Information</h3>

        <p><strong>Name:</strong> <span id="modalReporter"></span></p>
        <p><strong>Phone:</strong> <span id="modalPhone"></span></p>
        <p><strong>Email:</strong> <span id="modalEmail"></span></p>
    </div>
</div>

<script>
lucide.createIcons();

function openItemModal(card){

    document.getElementById('itemModal').style.display='block';

    document.getElementById('modalTitle').innerText = card.dataset.name;
    document.getElementById('modalDesc').innerText = card.dataset.desc;
    document.getElementById('modalLocation').innerText = card.dataset.location;
    document.getElementById('modalDate').innerText = card.dataset.date;
    document.getElementById('modalStatus').innerText = card.dataset.status;

    document.getElementById('modalReporter').innerText = card.dataset.reporter;
    document.getElementById('modalPhone').innerText = card.dataset.phone;
    document.getElementById('modalEmail').innerText = card.dataset.email;

    document.getElementById('modalPhoto').src = card.dataset.photo;
}

function closeItemModal(){
    document.getElementById('itemModal').style.display='none';
}

window.onclick = function(event){
    let modal = document.getElementById('itemModal');
    if(event.target == modal){
        modal.style.display='none';
    }
}
</script>

</body>
</html>