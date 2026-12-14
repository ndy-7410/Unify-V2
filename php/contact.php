<!DOCTYPE html>
<html lang="fr">
<?php
session_start();
?>

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Unify | Contact</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
</head>

<body class="bg-light d-flex flex-column min-vh-100">

    <div>
        <?php include 'navbar.php'; ?>
    </div>

    <section class="py-5 flex-grow-1 d-flex align-items-center px-3">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-md-8 col-lg-6">

                    <div class="text-center mb-5">
                        <h1 class="fw-bold mb-3">Nous contacter</h1>
                        <p class="text-muted">Une question ? Un problème ? Écrivez-nous.</p>
                    </div>

                    <div class="card shadow-sm border-0 rounded-4">
                        <div class="card-body p-4 p-md-5">

                            <form action="https://api.web3forms.com/submit" method="POST">

                                <input type="hidden" name="access_key" value="" />
                                <input type="hidden" name="subject" value="Nouveau message sur le site Unify" />
                                <input type="hidden" name="from_name" value="Unify | Contact" />

                                <div class="mb-4">
                                    <label for="name" class="form-label fw-semibold small text-muted">NOM</label>
                                    <input type="text" class="form-control rounded" id="name" name="name" placeholder="Votre nom complet" required>
                                </div>

                                <div class="mb-4">
                                    <label for="email" class="form-label fw-semibold small text-muted">EMAIL</label>
                                    <input type="email" class="form-control rounded" id="email" name="email" placeholder="nom@exemple.com" required>
                                </div>

                                <div class="mb-4">
                                    <label for="message" class="form-label fw-semibold small text-muted">MESSAGE</label>
                                    <textarea class="form-control rounded" id="message" name="message" rows="5" placeholder="Comment pouvons-nous vous aider ?" required></textarea>
                                </div>

                                <div class="d-grid mt-4">
                                    <button type="submit" class="btn btn-dark btn-lg rounded fw-medium d-flex align-items-center justify-content-center gap-2">
                                        Envoyer le message
                                        <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" fill="currentColor" class="bi bi-send-fill mb-1" viewBox="0 0 16 16">
                                            <path d="M15.964.686a.5.5 0 0 0-.65-.65L.767 5.855H.766l-.452.18a.5.5 0 0 0-.082.887l.41.26.001.002 4.995 3.178 3.178 4.995.002.002.26.41a.5.5 0 0 0 .886-.083l6-15Zm-1.833 1.89L6.637 10.07l-.215-.338a.5.5 0 0 0-.154-.154l-.338-.215 7.494-7.494 1.178-.471-.47 1.178Z" />
                                        </svg>
                                    </button>
                                </div>

                            </form>

                        </div>
                    </div>

                    <div class="text-center mt-4 text-muted small">
                        <p>Nous vous répondrons dans les plus brefs délais.</p>
                    </div>

                </div>
            </div>
        </div>
    </section>

    <div>
        <?php include 'footer.php'; ?>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
</body>

</html>