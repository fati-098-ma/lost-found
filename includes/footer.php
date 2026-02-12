    </main>
    <footer class="py-4 mt-5" style="background: linear-gradient(135deg, var(--university-navy) 0%, var(--university-blue) 100%); border-top: 5px solid var(--university-gold);">
        <div class="container text-white">
            <div class="row">
                <div class="col-md-4 mb-4">
                    <div class="university-logo-text mb-3">
                        <span class="university-main" style="font-size: 1.8rem;">RIPHAH</span>
                        <span class="university-sub" style="font-size: 0.9rem;">INTERNATIONAL UNIVERSITY</span>
                    </div>
                    <p class="mb-0">A platform to help reunite lost items with their owners.</p>
                </div>
                
                <div class="col-md-4 mb-4">
                    <h5 class="position-relative pb-2 mb-3" style="color: var(--university-gold);">Quick Links
                        <span style="position: absolute; bottom: 0; left: 0; width: 40px; height: 2px; background-color: var(--university-gold);"></span>
                    </h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><a href="<?= BASE_URL ?>" class="text-white text-decoration-none"><i class="fas fa-home me-2"></i> Home</a></li>
                        <li class="mb-2"><a href="<?= BASE_URL ?>browse" class="text-white text-decoration-none"><i class="fas fa-search me-2"></i> Browse Items</a></li>
                        <li class="mb-2"><a href="<?= BASE_URL ?>report" class="text-white text-decoration-none"><i class="fas fa-plus-circle me-2"></i> Report Item</a></li>
                    </ul>
                </div>

                <!-- Enhanced form feedback in footer.php -->
<div class="form-feedback"  style="
    position: fixed;
    top: 20px;
    right: 20px;
    z-index: 9999;
    max-width: 400px;
    display: none;
"></div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('form');
    const feedback = document.querySelector('.form-feedback');
    
    forms.forEach(form => {
        form.addEventListener('submit', function() {
            if(feedback) {
                // Show loader
                const loader = document.createElement('div');
                loader.className = 'loader-spinner';
                feedback.innerHTML = '';
                feedback.appendChild(loader);
                feedback.classList.add('show');
                feedback.style.display = 'flex';
            }
        });
    });
    
    // Handle form submission responses
    <?php if(isset($_SESSION['success'])): ?>
        showFeedback('success', '<?= addslashes($_SESSION['success']) ?>');
        <?php unset($_SESSION['success']); ?>
    <?php endif; ?>
    
    <?php if(isset($_SESSION['error'])): ?>
        showFeedback('error', '<?= addslashes($_SESSION['error']) ?>');
        <?php unset($_SESSION['error']); ?>
    <?php endif; ?>
    
    function showFeedback(type, message) {
        if(!feedback) return;
        
        const icon = document.createElement('i');
        icon.className = 'icon ' + (type === 'success' ? 'fas fa-check-circle' : 'fas fa-exclamation-circle');
        
        const text = document.createElement('div');
        text.textContent = message;
        
        feedback.innerHTML = '';
        feedback.appendChild(icon);
        feedback.appendChild(text);
        feedback.className = 'form-feedback show ' + type;
        feedback.style.display = 'flex';
        
        // Auto-hide after 5 seconds
        setTimeout(() => {
            feedback.classList.remove('show');
            setTimeout(() => {
                feedback.style.display = 'none';
            }, 400);
        }, 5000);
    }
});
</script>


                <div class="col-md-4 mb-4">
                    <h5 class="position-relative pb-2 mb-3" style="color: var(--university-gold);">Contact Us
                        <span style="position: absolute; bottom: 0; left: 0; width: 40px; height: 2px; background-color: var(--university-gold);"></span>
                    </h5>
                    <ul class="list-unstyled">
                        <li class="mb-2"><i class="fas fa-envelope me-2"></i> support@riphah.edu.pk</li>
                        <li class="mb-2"><i class="fas fa-phone me-2"></i> +92 (51) 111-510-510</li>
                        <li><i class="fas fa-map-marker-alt me-2"></i> Riphah International College Thokar Campus 2</li>
                    </ul>
                </div>
            </div>
            
            <hr class="bg-light">
            
            <div class="text-center pt-3">
                <p>&copy; <?= date('Y') ?> Riphah Lost & Found System. All rights reserved.</p>
                <div class="d-flex justify-content-center gap-3">
                    <a href="#" class="text-white"><i class="fab fa-facebook fa-lg"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-twitter fa-lg"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-instagram fa-lg"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-linkedin fa-lg"></i></a>
                </div>
            </div>
        </div>
    </footer>

    <!-- Bootstrap JS Bundle -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    
    <!-- Custom JavaScript -->
    <script>
        // Form validation
        (function() {
            'use strict';
            const forms = document.querySelectorAll('.needs-validation');
            
            Array.from(forms).forEach(form => {
                form.addEventListener('submit', event => {
                    if (!form.checkValidity()) {
                        event.preventDefault();
                        event.stopPropagation();
                    }
                    form.classList.add('was-validated');
                }, false);
            });
        })();
        
        // Auto-dismiss alerts
        document.addEventListener('DOMContentLoaded', () => {
            const alerts = document.querySelectorAll('.alert');
            alerts.forEach(alert => {
                setTimeout(() => {
                    bootstrap.Alert.getOrCreateInstance(alert).close();
                }, 5000);
            });
        });
    </script>
</body>
</html>