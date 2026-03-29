<?php
/**
 * Footer Component for Adhunik Krushi Bhandar
 * Contains contact information, links, and social media
 */
?>
<!-- Footer -->
<footer class="bg-dark text-white pt-5 pb-4 mt-5">
    <div class="container">
        <div class="row">
            <!-- Company Info -->
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="d-flex align-items-center mb-3">
                    <i class="fas fa-seedling text-success me-2 fs-3"></i>
                    <div>
                        <div class="fw-bold">Adhunik Krushi</div>
                        <small class="text-muted">Bhandar</small>
                    </div>
                </div>
                <p class="text-light">Your trusted partner for quality agricultural products. Empowering farmers with innovative solutions for sustainable farming.</p>
                <div class="social-links">
                    <a href="#" class="text-white me-3"><i class="fab fa-facebook-f fs-5"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-twitter fs-5"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-instagram fs-5"></i></a>
                    <a href="#" class="text-white me-3"><i class="fab fa-linkedin-in fs-5"></i></a>
                    <a href="#" class="text-white"><i class="fab fa-whatsapp fs-5"></i></a>
                </div>
            </div>
            
            <!-- Quick Links -->
            <div class="col-lg-2 col-md-6 mb-4">
                <h5 class="mb-3 text-success">Quick Links</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="index.php" class="text-white text-decoration-none">Home</a></li>
                    <li class="mb-2"><a href="pages/products.php" class="text-white text-decoration-none">All Products</a></li>
                    <li class="mb-2"><a href="#about" class="text-white text-decoration-none">About Us</a></li>
                    <li class="mb-2"><a href="#contact" class="text-white text-decoration-none">Contact</a></li>
                    <li class="mb-2"><a href="pages/cart.php" class="text-white text-decoration-none">Cart</a></li>
                </ul>
            </div>
            
            <!-- Product Categories -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="mb-3 text-success">Categories</h5>
                <ul class="list-unstyled">
                    <li class="mb-2"><a href="pages/products.php?category=Insecticides" class="text-white text-decoration-none">Insecticides</a></li>
                    <li class="mb-2"><a href="pages/products.php?category=Fungicides" class="text-white text-decoration-none">Fungicides</a></li>
                    <li class="mb-2"><a href="pages/products.php?category=PGR" class="text-white text-decoration-none">PGR</a></li>
                    <li class="mb-2"><a href="pages/products.php?category=Bio-pesticides" class="text-white text-decoration-none">Bio-pesticides</a></li>
                    <li class="mb-2"><a href="pages/products.php?category=Fertilizers" class="text-white text-decoration-none">Fertilizers</a></li>
                </ul>
            </div>
            
            <!-- Contact Info -->
            <div class="col-lg-3 col-md-6 mb-4">
                <h5 class="mb-3 text-success">Contact Us</h5>
                <div class="contact-info">
                    <p class="mb-2">
                        <i class="fas fa-map-marker-alt me-2 text-success"></i>
                        No. 16A, 5th Floor, A Wing,<br>
                        City Vista, Fountain Road,<br>
                        Kolte Patil Downtown, Kharadi,<br>
                        Pune – 411014, Maharashtra, India
                    </p>
                    <p class="mb-2">
                        <i class="fas fa-phone me-2 text-success"></i>
                        <a href="tel:+919272193939" class="text-white text-decoration-none">+91 9272193939</a>
                    </p>
                    <p class="mb-2">
                        <i class="fas fa-envelope me-2 text-success"></i>
                        <a href="mailto:Aadhunikshetitantra@gmail.com" class="text-white text-decoration-none">Aadhunikshetitantra@gmail.com</a>
                    </p>
                    <p class="mb-0">
                        <i class="fas fa-clock me-2 text-success"></i>
                        Monday - Saturday: 9:00 AM – 6:00 PM<br>
                        Sunday: Closed
                    </p>
                </div>
            </div>
        </div>
        
        <hr class="bg-secondary my-4">
        
        <!-- Bottom Footer -->
        <div class="row align-items-center">
            <div class="col-md-6">
                <p class="mb-0 text-light">&copy; <?php echo date('Y'); ?> Adhunik Krushi Bhandar. All rights reserved.</p>
            </div>
            <div class="col-md-6 text-md-end">
                <small class="text-light">
                    Designed with <i class="fas fa-heart text-danger"></i> for Farmers
                </small>
            </div>
        </div>
    </div>
</footer>

<!-- WhatsApp Floating Button -->
<a href="https://wa.me/919272193939" class="whatsapp-float" target="_blank">
    <i class="fab fa-whatsapp"></i>
</a>

<!-- Back to Top Button -->
<button id="backToTop" class="back-to-top">
    <i class="fas fa-arrow-up"></i>
</button>

<!-- Bootstrap JS -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<!-- AOS Animation JS -->
<script src="https://cdn.jsdelivr.net/npm/aos@2.3.4/dist/aos.js"></script>

<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@10/swiper-bundle.min.js"></script>

<!-- Custom JavaScript -->
<script>
    // ============================================
    // PREMIUM SEARCH FUNCTIONALITY
    // ============================================

    // Debounce function to limit API calls
    function debounce(func, delay) {
        let timeoutId;
        return function(...args) {
            clearTimeout(timeoutId);
            timeoutId = setTimeout(() => func(...args), delay);
        };
    }

    // Get DOM elements
    const searchInput = document.getElementById('searchInput');
    const searchDropdown = document.getElementById('searchDropdown');
    const searchResultsList = document.getElementById('searchResultsList');

    // Handle search input with debounce
    const performSearch = debounce(async (query) => {
        // Hide dropdown if query is too short
        if (query.length < 2) {
            searchDropdown.style.display = 'none';
            return;
        }

        // Show loading state
        searchResultsList.innerHTML = '<div class="search-loading"><div class="search-spinner"></div> Searching...</div>';
        searchDropdown.style.display = 'block';

        try {
            // Make AJAX request to search API
            const response = await fetch(`<?php echo BASE_URL; ?>ajax/search.php?q=${encodeURIComponent(query)}`);
            const data = await response.json();

            if (!data.success || data.results.length === 0) {
                searchResultsList.innerHTML = '<div class="search-no-results">No products found</div>';
                return;
            }

            // Build HTML for results
            let html = '';
            data.results.forEach(product => {
                html += `
                    <a href="<?php echo BASE_URL; ?>pages/product_detail.php?id=${product.id}" class="search-result-item">
                        <img src="<?php echo BASE_URL; ?>assets/images/products/${product.image}" 
                             alt="${product.name}" class="search-result-image">
                        <div class="search-result-content">
                            <div class="search-result-name">${product.name}</div>
                            <div class="search-result-category">${product.category}</div>
                        </div>
                        <div class="search-result-price">₹${parseFloat(product.price).toFixed(2)}</div>
                    </a>
                `;
            });

            searchResultsList.innerHTML = html;
        } catch (error) {
            console.error('Search error:', error);
            searchResultsList.innerHTML = '<div class="search-no-results">Error loading results</div>';
        }
    }, 300);

    // Listen to input changes
    if (searchInput) {
        searchInput.addEventListener('input', (e) => {
            const query = e.target.value.trim();
            performSearch(query);
        });

        // Handle Enter key - redirect to search results page
        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                const query = searchInput.value.trim();
                if (query.length >= 2) {
                    window.location.href = `<?php echo BASE_URL; ?>pages/search.php?q=${encodeURIComponent(query)}`;
                }
            }
        });

        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.search-container')) {
                searchDropdown.style.display = 'none';
            }
        });

        // Show dropdown again when input is focused
        searchInput.addEventListener('focus', () => {
            if (searchInput.value.trim().length >= 2) {
                searchDropdown.style.display = 'block';
            }
        });
    }
</script>

<!-- Custom JavaScript -->
<script src="assets/js/script.js"></script>

</body>
</html>
