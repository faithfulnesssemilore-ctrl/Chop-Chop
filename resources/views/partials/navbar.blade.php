      <div id="topbar" class="site-announcement">
         <div class="container site-announcement-inner">
            <span>Chop Chop Naija <span aria-hidden="true">·</span> Nigerian favourites, familiar global plates</span>
            <a href="tel:+2349026446100"><i class="fas fa-phone" aria-hidden="true"></i> 09026446100</a>
         </div>
      </div>
      <nav class="navbar navbar-expand-lg" id="nav" aria-label="Main navigation">
         <div class="container site-nav-inner">
            <a class="navbar-brand site-brand" href="{{ route('home') }}" aria-label="Chop Chop Naija home">
               <span class="site-brand-mark"><i class="fas fa-utensils" aria-hidden="true"></i></span>
               <span class="site-brand-copy"><strong>Chop Chop <em>Naija</em></strong><small>Good food, your way</small></span>
            </a>
            <button class="navbar-toggler site-nav-toggle" type="button" data-bs-toggle="collapse" data-bs-target="#navmenu" aria-controls="navmenu" aria-expanded="false" aria-label="Toggle navigation">
               <i class="fas fa-bars" aria-hidden="true"></i>
            </button>
            <div class="collapse navbar-collapse site-nav-collapse" id="navmenu">
               <div class="site-nav-links">
                  <a href="{{ route('home') }}">Home</a>
                  <a href="{{ route('home') }}#about">Our kitchen</a>
                  <a href="{{ route('products.index') }}">Menu</a>
                  <a href="{{ route('home') }}#gallery">Gallery</a>
                  <a href="{{ route('home') }}#reservation">Reservation</a>
                  <a href="{{ route('home') }}#contact-section">Contact</a>
               </div>
               <div class="site-nav-actions">
                  <button id="navSearchBtn" class="site-icon-button" type="button" aria-label="Search menu" title="Search menu"><i class="fas fa-search" aria-hidden="true"></i></button>
                  @auth
                     @if (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin'))
                        <a href="{{ route('admin.dashboard') }}" class="site-account-link"><i class="fas fa-gauge-high" aria-hidden="true"></i><span>Admin</span></a>
                     @else
                        <a href="{{ route('account.index') }}" class="site-account-link"><i class="fas fa-user" aria-hidden="true"></i><span>Account</span></a>
                     @endif
                  @else
                     <a href="{{ route('login') }}" class="site-account-link"><i class="fas fa-user" aria-hidden="true"></i><span>Sign in</span></a>
                  @endauth
                  <a href="{{ route('cart.show') }}" class="site-cart-link" aria-label="Shopping cart, {{ $cartItemCount ?? 0 }} {{ ($cartItemCount ?? 0) === 1 ? 'item' : 'items' }}">
                     <i class="fas fa-bag-shopping" aria-hidden="true"></i><span>Cart</span><span id="cartCount" class="cart-count">{{ $cartItemCount ?? 0 }}</span>
                  </a>
               </div>
            </div>
         </div>
      </nav>
      <div id="searchOv" role="dialog" aria-modal="true" aria-labelledby="searchOverlayTitle" aria-hidden="true">
         <button class="sovclose" id="searchClose" type="button" aria-label="Close search"><i class="fas fa-times" aria-hidden="true"></i></button>
         <div class="sovbox">
            <p class="site-eyebrow">Search the menu</p>
            <h2 id="searchOverlayTitle">What are you craving?</h2>
            <form class="sovinput" method="GET" action="{{ route('products.index') }}">
               <label for="searchInput" class="visually-hidden">Search dishes and ingredients</label>
               <input type="search" id="searchInput" name="q" value="{{ $searchQuery ?? '' }}" placeholder="Try jollof, suya, pizza..." autocomplete="off" maxlength="100"/>
               <button type="submit" aria-label="Search menu"><i class="fas fa-arrow-right" aria-hidden="true"></i></button>
            </form>
         </div>
      </div>
      <nav class="mobile-tabbar" aria-label="Quick navigation">
         <a href="{{ route('home') }}" class="{{ request()->routeIs('home') ? 'active' : '' }}"><i class="fas fa-house" aria-hidden="true"></i><span>Home</span></a>
         <a href="{{ route('products.index') }}" class="{{ request()->routeIs('products.*', 'menu') ? 'active' : '' }}"><i class="fas fa-utensils" aria-hidden="true"></i><span>Menu</span></a>
         <button id="mobileSearchBtn" type="button" aria-label="Search menu"><i class="fas fa-search" aria-hidden="true"></i><span>Search</span></button>
         <a href="{{ route('cart.show') }}" class="{{ request()->routeIs('cart.*') ? 'active' : '' }}"><i class="fas fa-bag-shopping" aria-hidden="true"></i><span>Cart</span><span class="cart-count mobile-cart-count">{{ $cartItemCount ?? 0 }}</span></a>
         @auth
            @if (auth()->user()->hasRole('super_admin') || auth()->user()->hasRole('admin'))
               <a href="{{ route('admin.dashboard') }}"><i class="fas fa-gauge-high" aria-hidden="true"></i><span>Admin</span></a>
            @else
               <a href="{{ route('account.index') }}" class="{{ request()->routeIs('account.*') ? 'active' : '' }}"><i class="fas fa-user" aria-hidden="true"></i><span>Account</span></a>
            @endif
         @else
            <a href="{{ route('login') }}"><i class="fas fa-user" aria-hidden="true"></i><span>Account</span></a>
         @endauth
      </nav>
