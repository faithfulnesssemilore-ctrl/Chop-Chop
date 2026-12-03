      <div id="topbar">
         <div class="container">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2">
               <div class="top-contact d-flex flex-wrap">
                  <span><i class="fas fa-phone-alt"></i>+1 (800) 123-4567</span>
                  <span><i class="fas fa-envelope"></i>hello@chopchopnaija.com</span>
                  <span><i class="fas fa-map-marker-alt"></i>42 Flavor Street, NY</span>
               </div>
               <div class="d-flex align-items-center gap-3">
                  <span class="ttag"><i class="fas fa-fire me-1"></i>Free Delivery Today!</span>
                  <div class="tsoc">
                     <a href="#"><i class="fab fa-facebook-f"></i></a>
                     <a href="#"><i class="fab fa-instagram"></i></a>
                     <a href="#"><i class="fab fa-tiktok"></i></a>
                     <a href="#"><i class="fab fa-youtube"></i></a>
                  </div>
               </div>
            </div>
         </div>
      </div>
      <nav class="navbar navbar-expand-lg" id="nav">
         <div class="container">
            <a class="navbar-brand" href="{{ route('home') }}">
               <div class="blogo">
                  <div class="bico"><i class="fas fa-utensils"></i></div>
                  <div>
                     <div class="bname">Chop <span>Chop Naija</span></div>
                     <div class="bsub">Nigerian Restaurant & Kitchen</div>
                  </div>
               </div>
            </a>
            <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu">
               <i class="fas fa-bars" style="color:var(--primary);font-size:1.35rem;"></i>
            </button>
            <div class="collapse navbar-collapse" id="navmenu">
               <ul class="navbar-nav mx-auto">
                  <li class="nav-item"><a class="nav-link active" href="#hero">Home</a></li>
                  <li class="nav-item"><a class="nav-link" href="#about">About</a></li>
                  <li class="nav-item"><a class="nav-link" href="#menu">Menu</a></li>
                  <li class="nav-item"><a class="nav-link" href="#chefs">Chefs</a></li>
                  <li class="nav-item"><a class="nav-link" href="#reservation">Reservation</a></li>
                  <li class="nav-item"><a class="nav-link" href="#testimonials">Reviews</a></li>
                  <li class="nav-item"><a class="nav-link" href="#contact-section">Contact</a></li>
               </ul>
               <div class="d-flex align-items-center gap-1">
                  <button id="navSearchBtn" title="Search"><i class="fas fa-search"></i></button>
                  @auth
                     @if (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="nav-link"><i class="fas fa-gauge-high me-1"></i>Admin</a>
                     @else
                        <a href="{{ route('account.orders.index') }}" class="nav-link"><i class="fas fa-user me-1"></i>My Orders</a>
                        @if (auth()->user()->hasRole('customer'))
                           <a href="{{ route('account.addresses.index') }}" class="nav-link">Addresses</a>
                           <a href="{{ route('account.wishlist.index') }}" class="nav-link">Wishlist</a>
                        @endif
                     @endif
                  @else
                     <a href="{{ route('login') }}" class="nav-link"><i class="fas fa-user me-1"></i>Sign in</a>
                  @endauth
                  <a href="{{ route('cart.show') }}" class="nav-link nav-cta" aria-label="Shopping cart, {{ $cartItemCount ?? 0 }} {{ ($cartItemCount ?? 0) === 1 ? 'item' : 'items' }}">
                     <i class="fas fa-shopping-bag me-1" aria-hidden="true"></i>My Cart
                     <span id="cartCount" class="badge bg-light text-dark ms-1">{{ $cartItemCount ?? 0 }}</span>
                  </a>
               </div>
            </div>
         </div>
      </nav>
      <div id="searchOv">
         <button class="sovclose" id="searchClose"><i class="fas fa-times"></i></button>
         <div class="sovbox">
            <h4>What are you craving today?</h4>
            <form class="sovinput" method="GET" action="{{ route('products.index') }}">
               <input type="search" id="searchInput" name="q" value="{{ $searchQuery ?? '' }}" placeholder="Search burgers, pizza, chicken..." autocomplete="off" maxlength="100"/>
               <button type="submit" aria-label="Search menu"><i class="fas fa-search" aria-hidden="true"></i></button>
            </form>
            <div class="sovcats">
               <div class="sovcat active" data-cat="all"><img src="{{ asset('assets/images/menu/1.jpg') }}" alt=""/>All Items</div>
               <div class="sovcat" data-cat="burgers"><img src="{{ asset('assets/images/menu/1.jpg') }}" alt=""/>Burgers</div>
               <div class="sovcat" data-cat="pizza"><img src="{{ asset('assets/images/menu/2.jpg') }}" alt=""/>Pizza</div>
               <div class="sovcat" data-cat="chicken"><img src="{{ asset('assets/images/menu/3.jpg') }}" alt=""/>Chicken</div>
               <div class="sovcat" data-cat="wraps"><img src="{{ asset('assets/images/menu/4.jpg') }}" alt=""/>Wraps</div>
               <div class="sovcat" data-cat="pasta"><img src="{{ asset('assets/images/menu/5.jpg') }}" alt=""/>Pasta</div>
               <div class="sovcat" data-cat="desserts"><img src="{{ asset('assets/images/menu/6.jpg') }}" alt=""/>Desserts</div>
            </div>
            <div class="sovtrend">
               <p><i class="fas fa-fire me-1" style="color:var(--secondary);"></i>Trending Searches</p>
               <span class="ttag">Smash Burger</span><span class="ttag">Nashville Chicken</span><span class="ttag">Truffle Pizza</span><span class="ttag">Lava Cake</span><span class="ttag">Loaded Fries</span><span class="ttag">Mango Shake</span>
            </div>
         </div>
      </div>
