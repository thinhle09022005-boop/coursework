<?php include 'templates/header.html.php'; ?>

<!-- Hero Section -->
<section class="hero-section text-white py-5">
    <div class="container">
        <div class="row align-items-center">
            <div class="col-lg-6">
                <h1 class="display-4 fw-bold">Welcome to Student Q&A</h1>
                <p class="lead">Get help with your coursework, share knowledge, and collaborate with fellow students.</p>
                <div class="mt-4">
                    <a href="add_post.php" class="btn btn-light btn-lg me-3"><i class="bi bi-plus-circle"></i> Ask a Question</a>
                    <a href="posts.php" class="btn btn-outline-light btn-lg"><i class="bi bi-search"></i> Browse Questions</a>
                </div>
            </div>
            <div class="col-lg-6 text-center">
                <i class="bi bi-chat-square-question" style="font-size: 15rem; opacity: 0.8;"></i>
            </div>
        </div>
    </div>
</section>

<!-- Features Section -->
<section class="py-5">
    <div class="container">
        <div class="row text-center mb-5">
            <div class="col">
                <h2>How It Works</h2>
                <p class="lead">Simple steps to get the help you need</p>
            </div>
        </div>
        <div class="row">
            <div class="col-md-4 text-center">
                <div class="card border-0 card-hover">
                    <div class="card-body">
                        <i class="bi bi-question-circle text-primary" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Ask Questions</h4>
                        <p>Post your coursework questions and get help from the community.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="card border-0 card-hover">
                    <div class="card-body">
                        <i class="bi bi-lightbulb text-warning" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Share Answers</h4>
                        <p>Help other students by sharing your knowledge and solutions.</p>
                    </div>
                </div>
            </div>
            <div class="col-md-4 text-center">
                <div class="card border-0 card-hover">
                    <div class="card-body">
                        <i class="bi bi-award text-success" style="font-size: 3rem;"></i>
                        <h4 class="mt-3">Build Reputation</h4>
                        <p>Earn recognition for your helpful contributions to the community.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<!-- Recent Questions -->
<section class="bg-light py-5">
    <div class="container">
        <div class="row mb-4">
            <div class="col">
                <h3>Recent Questions</h3>
            </div>
            <div class="col-auto">
                <a href="posts.php" class="btn btn-primary">View All Questions</a>
            </div>
        </div>
        <div class="row">
            <?php if (count($recent_questions) > 0): ?>
                <?php foreach ($recent_questions as $question): ?>
                <div class="col-md-6 mb-3">
                    <div class="card card-hover">
                        <div class="card-body">
                            <h5 class="card-title">
                                <a href="question_detail.php?id=<?= $question['id'] ?>" class="text-decoration-none">
                                    <?= htmlspecialchars($question['title']) ?>
                                </a>
                            </h5>
                            <p class="card-text text-muted">
                                <?= substr(strip_tags($question['content']), 0, 100) ?>
                                <?= strlen($question['content']) > 100 ? '...' : '' ?>
                            </p>
                            <div class="d-flex justify-content-between align-items-center">
                                <small class="text-muted">Posted by: <?= htmlspecialchars($question['username']) ?></small>
                                <span class="badge bg-primary"><?= htmlspecialchars($question['module_name']) ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="col-12 text-center">
                    <p class="text-muted">No questions yet. Be the first to ask!</p>
                    <?php if (isLoggedIn()): ?>
                        <a href="add_post.php" class="btn btn-primary">Ask First Question</a>
                    <?php else: ?>
                        <a href="login.php" class="btn btn-primary">Login to Ask Question</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</section>

<?php include 'templates/footer.html.php'; ?>