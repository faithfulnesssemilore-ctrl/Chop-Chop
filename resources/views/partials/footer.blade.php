      <footer class="site-footer">
         <div class="container site-footer-inner">
            <div class="site-footer-brand">
               <a class="site-brand" href="{{ route('home') }}"><span class="site-brand-mark"><i class="fas fa-utensils" aria-hidden="true"></i></span><span class="site-brand-copy"><strong>Chop Chop <em>Naija</em></strong><small>Good food, your way</small></span></a>
               <p>Nigerian favourites and familiar global plates, all in one menu.</p>
            </div>
            <nav class="site-footer-links" aria-label="Footer navigation">
               <h2 class="site-footer-heading">Explore</h2>
               <a href="{{ route('products.index') }}">Full menu</a>
               <a href="{{ route('cart.show') }}">Your cart</a>
               <a href="{{ route('home') }}#contact-section">Contact</a>
            </nav>
            <address class="site-footer-contact">
               <h2 class="site-footer-heading">Talk to us</h2>
               <a href="tel:+2349026446100"><i class="fas fa-phone" aria-hidden="true"></i> 09026446100</a>
               <a href="mailto:faithflnesssemilore@gmai.com"><i class="fas fa-envelope" aria-hidden="true"></i> faithflnesssemilore@gmai.com</a>
            </address>
         </div>
         <div class="container site-footer-bottom"><span>&copy; {{ date('Y') }} Chop Chop Naija</span></div>
      </footer>
      <!-- Back to top -->
      <button id="btt" type="button" aria-label="Back to top" onclick="window.scrollTo({top:0,behavior:'smooth'})"><i class="fas fa-chevron-up" aria-hidden="true"></i></button>