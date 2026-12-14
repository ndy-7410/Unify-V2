<?php
session_start();
?>
<!DOCTYPE html>
<html lang="fr">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Accès Refusé</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <section class="py-5 container px-3 flex-grow-1 d-flex justify-content-center align-items-center">
        <div class="text-center bg-white p-5 rounded-4 shadow-sm border border-light" style="max-width: 500px;">

            <div class="mb-4 text-danger" style="opacity: 0.85;">
                <svg xmlns="http://www.w3.org/2000/svg" width="80" height="80" fill="currentColor" class="bi bi-shield-lock-fill" viewBox="0 0 16 16">
                    <path fill-rule="evenodd" d="M8 0c-.69 0-1.843.265-2.928.56-1.11.3-2.229.655-2.887.87a1.54 1.54 0 0 0-1.044 1.262c-.596 4.477.787 7.795 2.465 9.99a11.777 11.777 0 0 0 2.517 2.453c.386.273.744.482 1.048.625.28.132.581.24.829.24s.548-.108.829-.24a7.159 7.159 0 0 0 1.048-.625 11.775 11.775 0 0 0 2.517-2.453c1.678-2.195 3.061-5.513 2.465-9.99a1.541 1.541 0 0 0-1.044-1.263 62.467 62.467 0 0 0-2.887-.87C9.843.266 8.69 0 8 0zm0 5a1.5 1.5 0 0 1 .5 2.915l.385 1.99a.5.5 0 0 1-.491.595h-.788a.5.5 0 0 1-.49-.595l.384-1.99A1.5 1.5 0 0 1 8 5z" />
                </svg>
            </div>

            <h1 class="display-6 fw-bold mb-3 text-dark">Accès Refusé</h1>

            <p class="text-muted mb-4">
                Oups ! Vous n'avez pas les autorisations nécessaires pour accéder à cette page. Cette zone est strictement réservée aux administrateurs.
            </p>

            <a href="index.php" class="btn btn-dark btn-lg rounded-pill px-4 shadow-sm">
                Retour à l'accueil
            </a>

        </div>
    </section>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>