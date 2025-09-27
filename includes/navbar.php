<nav
    class="navbar navbar-expand-lg navbar-light border-bottom position-fixed top-0 end-0">
    <div class="container-fluid">
        <h2 class="text-gradient fs-4 text-center mb-0">Task Tracker</h2>
        <button
            class="navbar-toggler"
            type="button"
            data-bs-toggle="collapse"
            data-bs-target="#navbarNav"
            aria-controls="navbarNav"
            aria-expanded="false"
            aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav d-none">
                <li class="nav-item">
                    <a class="nav-link" href="account.php">My Account</a>
                </li>
                <li class="nav-item">
                    <a class="nav-link" href="logout.php">Logout</a>
                </li>
            </ul>
            <div class="dropdown ms-auto">
                <button
                    type="button"
                    class="dropdown-toggle"
                    data-bs-toggle="dropdown"
                    aria-expanded="false">
                    <span><?php echo isset($_SESSION['first_name']) ? htmlspecialchars(strtoupper(substr($_SESSION['first_name'], 0, 1))) : '?'; ?></span>
                </button>
                <ul
                    class="dropdown-menu dropdown-menu-end dropdown-type_A"
                    aria-labelledby="navbarDropdown">
                    <li>
                        <a class="dropdown-item" href="account.php">My Account</a>
                    </li>
                    <li>
                        <a class="dropdown-item" href="logout.php">Logout</a>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</nav>