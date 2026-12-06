@extends('layouts.app')

@section('title', 'Chop Chop Naija | Nigerian Food, Made Easy')

@section('content')
      <section id="hero">
         <div class="hs hs1"></div>
         <div class="hs hs2"></div>
         <div class="hbgtxt">FOOD</div>
         <div class="container">
            <div class="row align-items-center g-5" style="min-height:88vh;">
               <div class="col-lg-6" data-aos="fade-up">
                  <div class="hbadge">
                     <div class="hbi"><i class="fas fa-star"></i></div>
                     <span>Naija heart. Nigerian favourites, all in one menu</span>
                  </div>
                  <h1 class="htitle">Pick your next plate.</h1>
                  <p class="hdesc">Explore Nigerian-inspired favourites, suya-seasoned bites, peppered chicken, shawarma and more. Browse the menu and order in naira.</p>
                  <div class="d-flex flex-wrap gap-3 mb-2">
                     <a href="{{ route('products.index') }}" class="btn-red"><i class="fas fa-utensils"></i>Explore Menu</a>
                     <a href="tel:+2349026446100" class="btn-play"><div class="pico"><i class="fas fa-phone"></i></div><span>Call Chop Chop</span></a>
                  </div>
               </div>
               <div class="col-lg-6" data-aos="fade-left" data-aos-delay="140">
                  <div style="position:relative;text-align:center;">
                     <div class="hcircle">
                        <img src="{{ asset('assets/images/banner-img.jpg') }}" alt="Burger" loading="eager" fetchpriority="high" decoding="async"/>
                     </div>
                     <div class="fcard fc1">
                        <div class="fcoi r"><i class="fas fa-fire"></i></div>
                        <div><span class="fcnum">Naija menu</span><span class="fcsm">Explore the dishes</span></div>
                     </div>
                     <div class="fcard fc2">
                        <div class="fcoi y"><i class="fas fa-star"></i></div>
                        <div><span class="fcnum">Naira prices</span><span class="fcsm">Shown before checkout</span></div>
                     </div>
                     <div class="fcard fc3">
                        <div class="fcoi g"><i class="fas fa-clock"></i></div>
                        <div><span class="fcnum">Order online</span><span class="fcsm">Add a delivery address</span></div>
                     </div>
                  </div>
               </div>
            </div>
         </div>
      </section>
      <!-- MARQUEE -->
      <div class="mqsec">
         <div class="mq-window">
         <div class="mqtrack">
            <div class="mqitem"><i class="fas fa-circle"></i>Crispy Fried Chicken</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Gourmet Burgers</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Artisan Pizzas</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Fresh Wraps &amp; Rolls</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Loaded Fries</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Ice Cream Shakes</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Grilled Sandwiches</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Crispy Fried Chicken</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Gourmet Burgers</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Artisan Pizzas</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Fresh Wraps &amp; Rolls</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Loaded Fries</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Ice Cream Shakes</div>
            <div class="mqitem"><i class="fas fa-circle"></i>Grilled Sandwiches</div>
         </div>
         </div>
         <button type="button" class="mq-toggle" id="marqueeToggle" aria-label="Pause moving menu highlights" aria-pressed="false" title="Pause moving menu highlights">
            <i class="fas fa-pause" aria-hidden="true"></i>
            <span class="visually-hidden">Pause moving menu highlights</span>
         </button>
      </div>
      <!-- CATEGORY -->
      <section id="category">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">What We Offer</span>
               <h2 class="stitle">Browse by <span>Category</span></h2>
               <div class="sline"></div>
               <p class="sdesc mx-auto" style="max-width:480px;">From sizzling burgers to exotic world cuisines - find your favourite in our menu</p>
            </div>
            <div class="row g-3 justify-content-center">
               <div class="col-6 col-sm-4 col-md-3 col-lg-2" data-aos="zoom-in" data-aos-delay="0">
                  <button type="button" class="catcard active" data-filter="all" aria-pressed="true">
                     <img class="catimg" src="{{ asset('assets/images/category/1.jpg') }}" alt="" loading="lazy" decoding="async"/>
                     <span class="catnm">All Items</span>
                     <span class="catct">{{ $products->count() }} {{ \Illuminate\Support\Str::plural('item', $products->count()) }}</span>
                  </button>
               </div>
               @foreach ($categories as $index => $category)
                  <div class="col-6 col-sm-4 col-md-3 col-lg-2" data-aos="zoom-in" data-aos-delay="{{ ($index + 1) * 70 }}">
                     <button type="button" class="catcard" data-filter="{{ $category['slug'] }}" aria-pressed="false">
                        <img class="catimg" src="{{ $category['image_url'] }}" alt="" loading="lazy"/>
                        <span class="catnm">{{ $category['name'] }}</span>
                        <span class="catct">{{ $category['product_count'] }} {{ \Illuminate\Support\Str::plural('item', $category['product_count']) }}</span>
                     </button>
                  </div>
               @endforeach
            </div>
         </div>
      </section>
      <!-- ABOUT -->
      <section id="about">
         <div class="container">
            <div class="row align-items-center g-5">
               <div class="col-lg-5" data-aos="fade-right">
                  <div class="astack">
                     <div class="aexp"><span class="anum">Naija</span><small>Food for<br/>everyday</small></div>
                     <div class="amain"><img src="{{ asset('assets/images/about1.jpg') }}" alt="Restaurant" loading="lazy" decoding="async"/></div>
                     <div class="asm"><img src="{{ asset('assets/images/about2.jpg') }}" alt="" loading="lazy" decoding="async"/></div>
                  </div>
               </div>
               <div class="col-lg-7" data-aos="fade-left">
                  <span class="slbl">Our Story</span>
                  <h2 class="stitle text-start">We Invite You to Visit<br/>Our <span>Food Restaurant</span></h2>
                  <div class="sline lft"></div>
                  <p class="sdesc mb-4">Chop Chop Naija brings Nigerian-inspired favourites and familiar quick bites together in one online menu. Choose what you like, add it to your order and enter your delivery details at checkout.</p>
                  <div class="mb-4">
                     <div class="fti">
                        <div class="ftico r"><i class="fas fa-leaf"></i></div>
                        <div>
                           <h6>Nigerian-inspired choices</h6>
                           <p>Explore suya-seasoned bites, peppered chicken, jollof spaghetti and other favourites on the current menu.</p>
                        </div>
                     </div>
                     <div class="fti">
                        <div class="ftico y"><i class="fas fa-coins"></i></div>
                        <div>
                           <h6>Prices shown in naira</h6>
                           <p>Check the price of each dish before adding it to your cart.</p>
                        </div>
                     </div>
                     <div class="fti">
                        <div class="ftico g"><i class="fas fa-shipping-fast"></i></div>
                        <div>
                           <h6>Delivery details at checkout</h6>
                           <p>Enter your Nigerian delivery address when you place an order.</p>
                        </div>
                     </div>
                  </div>
                  <a href="#menu" class="btn-red"><i class="fas fa-book-open"></i>View Full Menu</a>
               </div>
            </div>
         </div>
      </section>
      <!-- ============================================================
         MENU � FIX 3 (filter works) + FIX 4 (plus opens popup)
         ============================================================ -->
      <section id="menu">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">What's Cooking</span>
               <h2 class="stitle">Our Delicious <span>Menu</span></h2>
               <div class="sline"></div>
            </div>
            <!-- FIX 3 � filter buttons -->
            <div class="text-center mb-4" data-aos="fade-up">
               <button class="filtbtn active" data-f="all" aria-pressed="true">All</button>
               @foreach ($categories as $category)
                  <button class="filtbtn" data-f="{{ $category['slug'] }}" aria-pressed="false">{{ $category['name'] }}</button>
               @endforeach
            </div>
            <div class="row g-4" id="mgrid">
               @forelse ($products as $product)
                  <div class="col-sm-6 col-lg-4 mwrap" data-c="{{ str($product->category)->slug() }}" data-aos="fade-up">
                     <div class="mcard"
                        data-slug="{{ $product->slug }}"
                        data-stock="{{ $product->stock_quantity }}"
                        data-img="{{ $product->imageUrl() }}"
                        data-title="{{ $product->name }}"
                        data-cat="{{ $product->category }}"
                        data-price="₦{{ number_format($product->price_cents / 100, 2) }}"
                        data-desc="{{ $product->description }}">
                        <a class="mcard-link-overlay" href="{{ route('products.show', ['slug' => $product->slug]) }}" aria-label="View {{ $product->name }}"></a>
                        <div class="mimg">
                           <img src="{{ $product->imageUrl() }}" alt="{{ $product->name }}" loading="lazy" decoding="async"/>
                           @if ($product->stock_quantity === 0)
                              <div class="mbdg">Sold out</div>
                           @endif
                        </div>
                        <div class="mbody">
                           <div class="mcat">{{ $product->category }}</div>
                           <div class="mtit">{{ $product->name }}</div>
                           <div class="mdesc">{{ $product->description }}</div>
                           <div class="mfoot">
                              <div>
                                 <div class="mprice">₦{{ number_format($product->price_cents / 100, 2) }}</div>
                                 <div class="mstars">{{ $product->stock_quantity }} available</div>
                              </div>
                            

                              <button class="madd" type="button" title="View details" aria-label="View {{ $product->name }} details"><i class="fas fa-plus" aria-hidden="true"></i></button>
                           </div>
                        </div>
                     </div>
                  </div>
               @empty
                  <div class="col-12 text-center py-5">
                     <p class="sdesc">Our menu is being refreshed. Please check back soon.</p>
                  </div>
               @endforelse
            </div>
               <div class="text-center mt-5"><a href="{{ route('menu') }}" class="btn-red"><i class="fas fa-shopping-bag" aria-hidden="true"></i>Menu</a></div>
         
            <!-- end #mgrid -->
            <div class="text-center mt-5"><a href="{{ route('cart.show') }}" class="btn-red"><i class="fas fa-shopping-bag" aria-hidden="true"></i>View Cart</a></div>
         </div>
      </section>
	  
	  
      <!-- ============================================================
         FIX 4 � MENU DETAIL POPUP MODAL
         ============================================================ -->
      <div id="menuPop" role="dialog" aria-modal="true" aria-labelledby="mpTitle" aria-hidden="true">
         <div class="mpbox">
         <button class="mpclose" id="mpClose" type="button" aria-label="Close product details"><i class="fas fa-times" aria-hidden="true"></i></button>
         <div class="mpimg"><img id="mpImg" alt="" decoding="async"/></div>
            <div class="mpbody">
               <div id="mpCat"></div>
               <div id="mpTitle"></div>
               <div id="mpStars"></div>
               <div id="mpDesc"></div>
               <div id="mpPrice"></div>
               <div class="mpmeta" id="mpMeta"></div>
               <div class="mpqty">
                  <button class="mpqbtn" id="mpMinus" type="button" aria-label="Decrease quantity">-</button>
                  <span class="mpqnum" id="mpQnum">1</span>
                  <button class="mpqbtn" id="mpPlus" type="button" aria-label="Increase quantity">+</button>
                  <span style="font-size:.82rem;color:#aaa;margin-left:9px;">portion</span>
               </div>
               <div class="mptags" id="mpTags"></div>
               <button class="mpaddcart" id="mpAddCart" data-cart-url="{{ route('cart.items.store') }}"><i class="fas fa-shopping-cart" aria-hidden="true"></i>Add to Cart</button>
               <p id="mpCartMessage" class="small mt-2 mb-0" role="status" aria-live="polite"></p>
            </div>
         </div>
      </div>
      <!-- SPECIAL OFFER -->
      <section id="special">
         <div class="spbg"></div>
         <div class="container" style="position:relative;z-index:2;">
            <div class="row align-items-center g-5">
               <div class="col-lg-6" data-aos="fade-right">
                  <div class="sptag"><i class="fas fa-utensils me-1"></i>From our menu</div>
                  <h2 class="sptitle">Find something<br/>good to <span>eat</span></h2>
                  <p class="spdesc">Browse the current selection of Nigerian-inspired dishes and familiar favourites. Prices and availability are shown in the menu.</p>
                  <a href="{{ route('products.index') }}" class="btn-red"><i class="fas fa-shopping-bag"></i>Browse the menu</a>
               </div>
               <div class="col-lg-6" data-aos="fade-left">
                  <div class="spimgw">
                     <div class="spglow"></div>
                     <img src="{{ asset('assets/images/off-img.jpg') }}" alt="Dish from the Chop Chop Naija menu" loading="lazy" decoding="async"/>
                  </div>
               </div>
            </div>
         </div>
      </section>
	  
	  
      <!-- ============================================================
         GALLERY � FIX 7 (click opens detail popup)
         ============================================================ -->
      <section id="gallery">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">Food Showcase</span>
               <h2 class="stitle">Let's See Our <span>Fast Food</span></h2>
               <div class="sline"></div>
            </div>
            <div class="ggrid" data-aos="fade-up">
               <button type="button" class="gitem"
                  data-gi="0"
                  data-gimg="{{ asset('assets/images/portfolio/work1.jpg') }}"
                  data-gtitle="Gourmet Burgers"
                  data-gdesc="Browse the dishes currently listed on the Chop Chop Naija menu."
                  aria-label="View Gourmet Burgers gallery image">
                  <img src="{{ asset('assets/images/portfolio/work1-thumb.jpg') }}" alt="" loading="lazy" decoding="async"/>
                  <div class="gover" aria-hidden="true"><span><i class="fas fa-expand-alt"></i> Gourmet Burgers</span></div>
               </button>
               <button type="button" class="gitem"
                  data-gi="1"
                  data-gimg="{{ asset('assets/images/portfolio/work2.jpg') }}"
                  data-gtitle="Wood-Fired Pizza"
                  data-gdesc="A pizza option from the current menu."
                  aria-label="View Wood-Fired Pizza gallery image">
                  <img src="{{ asset('assets/images/portfolio/work2-thumb.jpg') }}" alt="" loading="lazy" decoding="async"/>
                  <div class="gover" aria-hidden="true"><span><i class="fas fa-expand-alt"></i> Wood-Fired Pizza</span></div>
               </button>
               <button type="button" class="gitem"
                  data-gi="2"
                  data-gimg="{{ asset('assets/images/portfolio/work3.jpg') }}"
                  data-gtitle="Crispy Fried Chicken"
                  data-gdesc="Peppered chicken options are listed in the current menu."
                  aria-label="View Crispy Fried Chicken gallery image">
                  <img src="{{ asset('assets/images/portfolio/work3-thumb.jpg') }}" alt="" loading="lazy" decoding="async"/>
                  <div class="gover" aria-hidden="true"><span><i class="fas fa-expand-alt"></i> Crispy Fried Chicken</span></div>
               </button>
               <button type="button" class="gitem"
                  data-gi="3"
                  data-gimg="{{ asset('assets/images/portfolio/work4.jpg') }}"
                  data-gtitle="Sweet Desserts"
                  data-gdesc="Handcrafted desserts - from molten lava cakes to artisan ice cream sundaes and seasonal pastries."
                  aria-label="View Sweet Desserts gallery image">
                  <img src="{{ asset('assets/images/portfolio/work4-thumb.jpg') }}" alt="" loading="lazy" decoding="async"/>
                  <div class="gover" aria-hidden="true"><span><i class="fas fa-expand-alt"></i> Sweet Desserts</span></div>
               </button>
               <button type="button" class="gitem"
                  data-gi="4"
                  data-gimg="{{ asset('assets/images/portfolio/work5.jpg') }}"
                  data-gtitle="Fresh Wraps &amp; Rolls"
                  data-gdesc="Loaded fresh wraps packed with grilled proteins, crunchy vegetables and our house-made sauces."
                  aria-label="View Fresh Wraps and Rolls gallery image">
                  <img src="{{ asset('assets/images/portfolio/work5-thumb.jpg') }}" alt="" loading="lazy" decoding="async"/>
                  <div class="gover" aria-hidden="true"><span><i class="fas fa-expand-alt"></i> Fresh Wraps &amp; Rolls</span></div>
               </button>
            </div>
         </div>
      </section>
      <!-- FIX 7 � GALLERY POPUP -->
      <div id="galPop" role="dialog" aria-modal="true" aria-labelledby="gpTitle" aria-hidden="true">
         <div class="gpbox">
         <button class="gpclose" id="gpClose" type="button" aria-label="Close gallery"><i class="fas fa-times" aria-hidden="true"></i></button>
         <img id="gpImg" alt="" decoding="async"/>
            <div class="gpcap">
               <h5 id="gpTitle"></h5>
               <p id="gpDesc"></p>
            </div>
            <div class="gpnav">
               <button id="gpPrev" type="button" aria-label="Previous gallery image"><i class="fas fa-chevron-left me-1" aria-hidden="true"></i>Prev</button>
               <button id="gpNext" type="button" aria-label="Next gallery image">Next <i class="fas fa-chevron-right ms-1" aria-hidden="true"></i></button>
            </div>
         </div>
      </div>
	  
	  
      <!-- ============================================================
         HISTORY � FIX 8 (alternating left/right text)
         ============================================================ -->
      <section id="history">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">Our Journey</span>
               <h2 class="stitle">A History of <span>Restaurant</span></h2>
               <div class="sline"></div>
               <p class="sdesc mx-auto" style="max-width:480px;">Browse the menu, choose your dishes and share your delivery details when you place an order.</p>
            </div>
            <div class="timeline" data-aos="fade-up">
               <!-- ODD ? text on LEFT -->
               <div class="tli">
                  <div class="tl-left">
                     <div class="tlyear">01</div>
                     <h5>Browse the menu</h5>
                     <p>Explore the current selection of Nigerian-inspired dishes and familiar favourites.</p>
                  </div>
                  <div class="tl-center">
                     <div class="tldot"></div>
                  </div>
                  <div class="tl-right">
                     <div class="tlyear">01</div>
                     <h5>Browse the menu</h5>
                     <p>Explore the current selection of Nigerian-inspired dishes and familiar favourites.</p>
                  </div>
               </div>
               <!-- EVEN ? text on RIGHT -->
               <div class="tli">
                  <div class="tl-left">
                     <div class="tlyear">02</div>
                     <h5>Choose your dishes</h5>
                     <p>Check each dish's description, current price and availability before adding it to your cart.</p>
                  </div>
                  <div class="tl-center">
                     <div class="tldot"></div>
                  </div>
                  <div class="tl-right">
                     <div class="tlyear">02</div>
                     <h5>Choose your dishes</h5>
                     <p>Check each dish's description, current price and availability before adding it to your cart.</p>
                  </div>
               </div>
               <!-- ODD ? text on LEFT -->
               <div class="tli">
                  <div class="tl-left">
                     <div class="tlyear">03</div>
                     <h5>Review your cart</h5>
                     <p>Update quantities and add any special instructions before checkout.</p>
                  </div>
                  <div class="tl-center">
                     <div class="tldot"></div>
                  </div>
                  <div class="tl-right">
                     <div class="tlyear">03</div>
                     <h5>Review your cart</h5>
                     <p>Update quantities and add any special instructions before checkout.</p>
                  </div>
               </div>
               <!-- EVEN ? text on RIGHT -->
               <div class="tli">
                  <div class="tl-left">
                     <div class="tlyear">04</div>
                     <h5>Enter delivery details</h5>
                     <p>Provide your contact details and Nigerian delivery address when placing your order.</p>
                  </div>
                  <div class="tl-center">
                     <div class="tldot"></div>
                  </div>
                  <div class="tl-right">
                     <div class="tlyear">04</div>
                     <h5>Enter delivery details</h5>
                     <p>Provide your contact details and Nigerian delivery address when placing your order.</p>
                  </div>
               </div>
            </div>
         </div>
      </section>
	  
	  
      <!-- CHEFS -->
      <section id="chefs">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">Our Kitchen</span>
               <h2 class="stitle">Nigerian-inspired <span>favourites</span></h2>
               <div class="sline"></div>
            </div>
            <p class="sdesc mx-auto text-center" style="max-width:560px;">Explore the current menu for dishes inspired by Nigerian flavours, including suya-seasoned bites, peppered chicken and jollof spaghetti.</p>
         </div>
      </section>
	  
	  
      <!-- HOURS -->
      <section id="hours">
         <div class="hrsbg"></div>
         <div class="container" style="position:relative;z-index:2;">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl" style="color:#a5d6bc;">Before you order</span>
               <h2 class="stitle" style="color:#fff;">Check delivery <span style="color:var(--secondary);">availability</span></h2>
               <div class="sline"></div>
            </div>
            <div class="row g-4 align-items-start">
               <div class="col-lg-5" data-aos="fade-right">
                  <div class="hrscard">
                     <div class="hrsrow">
                        <span class="hrsday"><i class="fas fa-clock me-2" style="color:var(--secondary);"></i>Current hours</span>
                        <span class="hrstime">Call to confirm today's hours.</span>
                     </div>
                  </div>
               </div>
               <div class="col-lg-3" data-aos="zoom-in">
                  <div class="hrscta">
                     <i class="fas fa-truck-fast fa-2x mb-3" style="color:rgba(255,255,255,.8);"></i>
                     <h4>Order Online</h4>
                     <p>Confirm delivery availability for your area before ordering.</p>
                     <a href="{{ route('products.index') }}" class="btnw">Browse menu</a>
                  </div>
               </div>
               <div class="col-lg-4" data-aos="fade-left">
                  <div class="hrscard">
                     <h5 style="color:#fff;margin-bottom:18px;font-family:'Poppins',sans-serif;font-size:.95rem;font-weight:700;"><i class="fas fa-map-marker-alt me-2" style="color:var(--secondary);"></i>Find Us</h5>
                     <div class="hrsrow"><span class="hrsday"><i class="fas fa-location-dot me-2" style="color:var(--secondary);"></i>Delivery area</span><span class="hrstime" style="font-size:.8rem;">Call to confirm</span></div>
                     <div class="hrsrow"><span class="hrsday"><i class="fas fa-phone me-2" style="color:var(--secondary);"></i>Phone</span><a class="hrstime" href="tel:+2349026446100" style="font-size:.8rem;">09026446100</a></div>
                     <div class="hrsrow"><span class="hrsday"><i class="fas fa-envelope me-2" style="color:var(--secondary);"></i>Email</span><a class="hrstime" href="mailto:faithflnesssemilore@gmai.com" style="font-size:.8rem;">faithflnesssemilore@gmai.com</a></div>
                  </div>
               </div>
            </div>
         </div>
      </section>
	  
	  
      <!-- CUSTOMER FEEDBACK TEMPLATE -->
      <section id="testimonials">
         <div class="container">
            <div class="feedback-heading text-center" data-aos="fade-up">
               <span class="slbl">Customer feedback</span>
               <h2 class="stitle">A space for <span>real voices</span></h2>
               <div class="sline"></div>
               <p class="sdesc mx-auto">Sample layout only. These placeholders are not published customer reviews.</p>
            </div>
               <div class="feedback-carousel-toolbar">
                  <button type="button" class="feedback-motion-toggle" id="feedbackMotionToggle" aria-label="Pause customer feedback carousel" aria-pressed="false" title="Pause customer feedback carousel">
                     <i class="fas fa-pause" aria-hidden="true"></i>
                     <span class="visually-hidden">Pause customer feedback carousel</span>
                  </button>
               </div>
            <div class="swiper tesSwiper" role="region" aria-label="Customer feedback sample templates" data-aos="fade-up">
               <div class="swiper-wrapper">
                  <x-customer-feedback-card
                     prompt="How was the food?"
                     quote="[Customer's own words about flavour, portion and presentation.]"
                     detail="[Dish name]"
                  />
                  <x-customer-feedback-card
                     prompt="How did delivery feel?"
                     quote="[Customer's own words about timing, packaging and warmth.]"
                     detail="[Delivery experience]"
                  />
                  <x-customer-feedback-card
                     prompt="Would you order again?"
                     quote="[Customer's own words about the overall experience.]"
                     detail="[Order reference]"
                  />
                  <x-customer-feedback-card
                     prompt="What made it memorable?"
                     quote="[Customer's own words about the detail they appreciated most.]"
                     detail="[Favourite detail]"
                  />
               </div>
               <div class="swiper-pagination feedback-pagination" aria-label="Feedback template slides"></div>
            </div>
            <div class="text-center feedback-cta">
               <a href="#contact-section" class="btn-red"><i class="fas fa-comment-dots" aria-hidden="true"></i>Share your feedback</a>
            </div>
         </div>
      </section>
	  
      <!-- RESERVATION FORM -->
      <section id="reservation">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">Book a Table</span>
               <h2 class="stitle">Make a <span>Reservation</span></h2>
               <div class="sline"></div>
               <p class="sdesc mx-auto" style="max-width:480px;">Reserve your table for a memorable dining experience. We recommend booking 24 hours in advance for weekend evenings.</p>
            </div>
            <div class="row g-4 align-items-start">
               <div class="col-lg-4" data-aos="fade-right">
                  <div style="background:var(--dark);border-radius:18px;padding:36px;">
                     <h4 style="color:#fff;font-size:1.3rem;margin-bottom:8px;">Contact Info</h4>
                     <p style="color:rgba(255,255,255,.55);font-size:.85rem;margin-bottom:26px;">We're happy to help you plan the perfect dining experience.</p>
                     <div class="d-flex flex-column gap-3">
                        <div class="d-flex align-items-center gap-3">
                           <div style="width:46px;height:46px;border-radius:11px;background:rgba(232,40,26,.2);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;flex-shrink:0;"><i class="fas fa-clock"></i></div>
                           <div><strong style="display:block;color:#ccc;font-size:.78rem;text-transform:uppercase;letter-spacing:.8px;">Opening Hours</strong><span style="color:#fff;font-size:.87rem;">Call to confirm today's hours</span></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                           <div style="width:46px;height:46px;border-radius:11px;background:rgba(232,40,26,.2);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;flex-shrink:0;"><i class="fas fa-phone-alt"></i></div>
                           <div><strong style="display:block;color:#ccc;font-size:.78rem;text-transform:uppercase;letter-spacing:.8px;">Call for Booking</strong><a href="tel:+2349026446100" style="color:#fff;font-size:.87rem;">09026446100</a></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                           <div style="width:46px;height:46px;border-radius:11px;background:rgba(232,40,26,.2);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;flex-shrink:0;"><i class="fas fa-users"></i></div>
                           <div><strong style="display:block;color:#ccc;font-size:.78rem;text-transform:uppercase;letter-spacing:.8px;">Group Dining</strong><span style="color:#fff;font-size:.87rem;">Special menus for 10+ guests</span></div>
                        </div>
                        <div class="d-flex align-items-center gap-3">
                           <div style="width:46px;height:46px;border-radius:11px;background:rgba(232,40,26,.2);display:flex;align-items:center;justify-content:center;color:var(--primary);font-size:1.1rem;flex-shrink:0;"><i class="fas fa-map-marker-alt"></i></div>
                           <div><strong style="display:block;color:#ccc;font-size:.78rem;text-transform:uppercase;letter-spacing:.8px;">Delivery area</strong><span style="color:#fff;font-size:.87rem;">Call to confirm availability</span></div>
                        </div>
                     </div>
                  </div>
               </div>
               <div class="col-lg-8" data-aos="fade-left">
                  <div class="fcard">
                     <form method="POST" action="{{ route('reservations.store') }}">
                     @csrf
                     <div class="row g-3">
                        <div class="col-sm-6"><label class="flbl" for="reservation-name">Full Name *</label><input id="reservation-name" name="name" type="text" class="fctrl" placeholder="John Doe" value="{{ old('name') }}" required/>@error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6"><label class="flbl" for="reservation-phone">Phone Number *</label><input id="reservation-phone" name="phone" type="tel" class="fctrl" placeholder="+234 800 000 0000" value="{{ old('phone') }}" required/>@error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6"><label class="flbl" for="reservation-email">Email Address *</label><input id="reservation-email" name="email" type="email" class="fctrl" placeholder="you@email.com" value="{{ old('email') }}" required/>@error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6">
                           <label class="flbl" for="reservation-guests">Number of Guests *</label>
                           <select id="reservation-guests" name="guests" class="fctrl" required>
                              <option value="1" @selected(old('guests') == '1')>1 Person</option>
                              <option value="2" @selected(old('guests') == '2')>2 People</option>
                              <option value="4" @selected(old('guests') == '4')>3 - 4 People</option>
                              <option value="6" @selected(old('guests') == '6')>5 - 6 People</option>
                              <option value="8" @selected(old('guests') == '8')>7 - 10 People</option>
                              <option value="12" @selected(old('guests') == '12')>10+ People</option>
                           </select>
                           @error('guests')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-sm-6"><label class="flbl" for="reservation-date">Date *</label><input id="reservation-date" name="date" type="date" class="fctrl" value="{{ old('date') }}" required/>@error('date')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6">
                           <label class="flbl" for="reservation-time">Time *</label>
                           <select id="reservation-time" name="time" class="fctrl" required>
                              <option value="09:00" @selected(old('time') === '09:00')>09:00 AM</option>
                              <option value="10:00" @selected(old('time') === '10:00')>10:00 AM</option>
                              <option value="11:00" @selected(old('time') === '11:00')>11:00 AM</option>
                              <option value="12:00" @selected(old('time') === '12:00')>12:00 PM</option>
                              <option value="13:00" @selected(old('time') === '13:00')>01:00 PM</option>
                              <option value="14:00" @selected(old('time') === '14:00')>02:00 PM</option>
                              <option value="18:00" @selected(old('time') === '18:00')>06:00 PM</option>
                              <option value="19:00" @selected(old('time') === '19:00')>07:00 PM</option>
                              <option value="20:00" @selected(old('time') === '20:00')>08:00 PM</option>
                              <option value="21:00" @selected(old('time') === '21:00')>09:00 PM</option>
                              <option value="22:00" @selected(old('time') === '22:00')>10:00 PM</option>
                           </select>
                           @error('time')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12"><label class="flbl" for="reservation-requests">Special Requests</label><textarea id="reservation-requests" name="special_requests" class="fctrl" rows="3" placeholder="Allergies, dietary needs, special occasions...">{{ old('special_requests') }}</textarea>@error('special_requests')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><button type="submit" class="btn-red w-100 justify-content-center" id="resBtn"><i class="fas fa-calendar-check"></i>Confirm Reservation</button></div>
                     </div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </section>
	  
      <!-- NEWSLETTER -->
      <section id="contact-section">
         <div class="container">
            <div class="text-center mb-5" data-aos="fade-up">
               <span class="slbl">Get In Touch</span>
               <h2 class="stitle">Contact <span>Us</span></h2>
               <div class="sline"></div>
               <p class="sdesc mx-auto" style="max-width:480px;">Have a question, feedback, or want to plan a special event? We'd love to hear from you.</p>
            </div>
            <div class="row g-4">
               <div class="col-lg-4" data-aos="fade-right">
                  <div class="ctdark">
                     <h4>Let's Talk</h4>
                     <p class="ctsub">We typically respond within 2 hours during business hours.</p>
                     <div class="ctitem">
                        <div class="cticon"><i class="fas fa-map-marker-alt"></i></div>
                        <div class="ctinfo"><strong>Delivery area</strong><span>Contact us to confirm delivery availability for your location.</span></div>
                     </div>
                     <div class="ctitem">
                        <div class="cticon"><i class="fas fa-phone-alt"></i></div>
                        <div class="ctinfo"><strong>Phone</strong><a href="tel:+2349026446100">09026446100</a></div>
                     </div>
                     <div class="ctitem">
                        <div class="cticon"><i class="fas fa-envelope"></i></div>
                        <div class="ctinfo"><strong>Email</strong><a href="mailto:faithflnesssemilore@gmai.com">faithflnesssemilore@gmai.com</a></div>
                     </div>
                     <div class="ctitem">
                        <div class="cticon"><i class="fas fa-clock"></i></div>
                        <div class="ctinfo"><strong>Working Hours</strong><span>Call to confirm today's hours</span></div>
                     </div>
                  </div>
               </div>
               <div class="col-lg-8" data-aos="fade-left">
                  <div class="fcard">
                     <form method="POST" action="{{ route('contact.store') }}">
                     @csrf
                     <div class="row g-3">
                        <div class="col-sm-6"><label class="flbl" for="contact-name">Your Name *</label><input id="contact-name" name="name" type="text" class="fctrl" placeholder="John Doe" value="{{ old('name') }}" required/>@error('name')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6"><label class="flbl" for="contact-email">Email Address *</label><input id="contact-email" name="email" type="email" class="fctrl" placeholder="you@email.com" value="{{ old('email') }}" required/>@error('email')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6"><label class="flbl" for="contact-phone">Phone Number</label><input id="contact-phone" name="phone" type="tel" class="fctrl" placeholder="+234 800 000 0000" value="{{ old('phone') }}"/>@error('phone')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-sm-6">
                           <label class="flbl" for="contact-subject">Subject *</label>
                           <select id="contact-subject" name="subject" class="fctrl" required>
                              <option value="general_inquiry" @selected(old('subject') === 'general_inquiry')>General Inquiry</option>
                              <option value="catering_events" @selected(old('subject') === 'catering_events')>Catering &amp; Events</option>
                              <option value="feedback" @selected(old('subject') === 'feedback')>Feedback</option>
                              <option value="partnership" @selected(old('subject') === 'partnership')>Partnership</option>
                              <option value="media_press" @selected(old('subject') === 'media_press')>Media &amp; Press</option>
                           </select>
                           @error('subject')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                        </div>
                        <div class="col-12"><label class="flbl" for="contact-message">Message *</label><textarea id="contact-message" name="message" class="fctrl" rows="5" placeholder="Write your message here..." required>{{ old('message') }}</textarea>@error('message')<div class="invalid-feedback d-block">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><button type="submit" class="btn-red" id="ctcBtn"><i class="fas fa-paper-plane"></i>Send Message</button></div>
                     </div>
                     </form>
                  </div>
               </div>
            </div>
         </div>
      </section>
	  
      <!-- FOOTER -->

@endsection
