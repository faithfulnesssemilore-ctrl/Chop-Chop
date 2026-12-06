AOS.init({
    duration: 560,
    once: true,
    offset: 60,
    easing: 'ease-out-cubic'
});

document.addEventListener('visibilitychange', function() {
    document.body.classList.toggle('motion-paused', document.hidden);
});

var marqueeToggle = document.getElementById('marqueeToggle');
if (marqueeToggle) {
    marqueeToggle.addEventListener('click', function() {
        var isPaused = document.querySelector('.mqsec').classList.toggle('is-paused');
        var label = isPaused ? 'Resume moving menu highlights' : 'Pause moving menu highlights';

        this.setAttribute('aria-pressed', String(isPaused));
        this.setAttribute('aria-label', label);
        this.setAttribute('title', label);
        this.querySelector('i').className = isPaused ? 'fas fa-play' : 'fas fa-pause';
        this.querySelector('.visually-hidden').textContent = label;
    });
}

/* NAVBAR SCROLL & ACTIVE LINK  */
window.addEventListener('scroll', function() {
    document.getElementById('nav').classList.toggle('scrolled', window.scrollY > 60);
    var backToTop = document.getElementById('btt');
    if (backToTop) backToTop.classList.toggle('show', window.scrollY > 300);
    document.querySelectorAll('section[id]').forEach(function(sec) {
        var top = sec.offsetTop - 110,
            bot = top + sec.offsetHeight;
        if (window.scrollY >= top && window.scrollY < bot) {
            document.querySelectorAll('.nav-link').forEach(function(l) {
                l.classList.remove('active');
            });
            var lnk = document.querySelector('.nav-link[href="#' + sec.id + '"]');
            if (lnk) lnk.classList.add('active');
        }
    });
});

/*  SMOOTH SCROLL + MOBILE NAV CLOSE  */
document.querySelectorAll('a[href^="#"]').forEach(function(a) {
    a.addEventListener('click', function(e) {
        var href = this.getAttribute('href');
        if (href === '#') return;
        var t = document.querySelector(href);
        if (t) {
            e.preventDefault();
            // Close Bootstrap mobile navbar if open
            var navCollapse = document.getElementById('navmenu');
            if (navCollapse && navCollapse.classList.contains('show')) {
                var bsCollapse = bootstrap.Collapse.getInstance(navCollapse);
                if (bsCollapse) {
                    bsCollapse.hide();
                } else {
                    navCollapse.classList.remove('show');
                }
            }
            // Scroll after slight delay to let navbar close
            setTimeout(function() {
                window.scrollTo({
                    top: t.offsetTop - 78,
                    behavior: 'smooth'
                });

                if (t.matches('[tabindex="-1"]')) {
                    t.focus({ preventScroll: true });
                }
            }, 50);
        }
    });
});


var searchOv = document.getElementById('searchOv');
var searchReturnFocus = null;

function openSearch() {
    searchReturnFocus = document.activeElement;
    searchOv.classList.add('open');
    searchOv.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    setTimeout(function() {
        if (searchOv.classList.contains('open')) {
            document.getElementById('searchInput').focus();
        }
    }, 220);
}

document.getElementById('navSearchBtn')?.addEventListener('click', openSearch);
document.getElementById('mobileSearchBtn')?.addEventListener('click', openSearch);
document.getElementById('catalogSearchBtn')?.addEventListener('click', openSearch);

document.getElementById('catalog-filter-form')?.addEventListener('submit', function () {
    [
        ['catalog-min', 'catalog-min-minor'],
        ['catalog-max', 'catalog-max-minor']
    ].forEach(function(ids) {
        var amount = document.getElementById(ids[0]).value;
        document.getElementById(ids[1]).value = amount === '' ? '' : Math.round(Number(amount) * 100);
    });
});

document.getElementById('searchClose').addEventListener('click', closeSearch);

// Close when clicking backdrop
searchOv.addEventListener('click', function(e) {
    if (e.target === searchOv) closeSearch();
});

function closeSearch() {
    var wasOpen = searchOv.classList.contains('open');
    searchOv.classList.remove('open');
    searchOv.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (wasOpen && searchReturnFocus instanceof HTMLElement) {
        searchReturnFocus.focus();
        searchReturnFocus = null;
    }
}

// Category buttons inside search box
document.querySelectorAll('.sovcat').forEach(function(btn) {
    btn.addEventListener('click', function() {
        document.querySelectorAll('.sovcat').forEach(function(b) {
            b.classList.remove('active');
        });
        this.classList.add('active');
        var f = this.getAttribute('data-cat');
        if (!document.getElementById('menu')) return;
        closeSearch();
        setTimeout(function() {
            filterMenu(f);
            document.getElementById('menu').scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }, 300);
    });
});

// Trending tags fill the search input
document.querySelectorAll('.sovtrend .ttag').forEach(function(t) {
    t.addEventListener('click', function() {
        document.getElementById('searchInput').value = this.textContent.trim();
        document.getElementById('searchInput').focus();
    });
});


function filterMenu(cat) {
    // sync filter buttons
    document.querySelectorAll('.filtbtn').forEach(function(b) {
        b.classList.toggle('active', b.getAttribute('data-f') === cat);
        b.setAttribute('aria-pressed', b.getAttribute('data-f') === cat ? 'true' : 'false');
    });
    // sync category cards
    document.querySelectorAll('.catcard').forEach(function(c) {
        c.classList.toggle('active', c.getAttribute('data-filter') === cat);
        c.setAttribute('aria-pressed', c.getAttribute('data-filter') === cat ? 'true' : 'false');
    });
    // show/hide menu cards
    document.querySelectorAll('.mwrap').forEach(function(w) {
        var c = w.getAttribute('data-c');
        if (cat === 'all' || c === cat) {
            w.classList.remove('gone');
            w.style.opacity = '0';
            w.style.transform = 'translateY(16px)';
            setTimeout(function() {
                w.style.transition = 'opacity .38s,transform .38s';
                w.style.opacity = '1';
                w.style.transform = 'translateY(0)';
            }, 60);
        } else {
            w.classList.add('gone');
        }
    });
}

// Filter buttons
document.querySelectorAll('.filtbtn').forEach(function(btn) {
    btn.addEventListener('click', function() {
        filterMenu(this.getAttribute('data-f'));
    });
});

// Category section cards â†’ scroll + filter
document.querySelectorAll('.catcard').forEach(function(card) {
    card.addEventListener('click', function() {
        var f = this.getAttribute('data-filter');
        window.scrollTo({
            top: document.getElementById('menu').offsetTop - 80,
            behavior: 'smooth'
        });
        setTimeout(function() {
            filterMenu(f);
        }, 480);
    });
});


var menuPop = document.getElementById('menuPop');
var menuPopReturnFocus = null;
function closeMenuPop() {
    if (!menuPop) return;
    var wasOpen = menuPop.classList.contains('open');
    menuPop.classList.remove('open');
    menuPop.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (wasOpen && menuPopReturnFocus instanceof HTMLElement) {
        menuPopReturnFocus.focus();
        menuPopReturnFocus = null;
    }
}

if (menuPop) {
var mpQty = 1;
var selectedProductSlug = '';
var selectedProductStock = 0;

function openMenuPop(card) {
    menuPopReturnFocus = document.activeElement;
    var img = card.getAttribute('data-img');
    var title = card.getAttribute('data-title');
    var cat = card.getAttribute('data-cat');
    var price = card.getAttribute('data-price');
    var old = card.getAttribute('data-old');
    var rating = parseFloat(card.getAttribute('data-rating'));
    var reviews = card.getAttribute('data-reviews');
    var cal = card.getAttribute('data-cal');
    var time = card.getAttribute('data-time');
    var desc = card.getAttribute('data-desc');
    var tags = card.getAttribute('data-tags') || '';
    selectedProductSlug = card.getAttribute('data-slug');
    selectedProductStock = parseInt(card.getAttribute('data-stock'), 10) || 0;

    document.getElementById('mpImg').setAttribute('src', img);
    document.getElementById('mpCat').textContent = cat;
    document.getElementById('mpTitle').textContent = title;

    document.getElementById('mpStars').textContent = selectedProductStock + ' available';

    document.getElementById('mpDesc').textContent = desc;

    document.getElementById('mpPrice').innerHTML =
        price + (old ? '<small style="color:#ccc;text-decoration:line-through;margin-left:8px;font-size:1rem;">' + old + '</small>' : '');

    document.getElementById('mpMeta').textContent = '';

    document.getElementById('mpTags').innerHTML =
        tags.split(',').filter(Boolean).map(function(t) {
            return '<span class="mptag">' + t.trim() + '</span>';
        }).join('');

    mpQty = 1;
    document.getElementById('mpQnum').textContent = 1;
    document.getElementById('mpAddCart').innerHTML = '<i class="fas fa-shopping-cart"></i> Add to Cart';
    document.getElementById('mpAddCart').style.background = '';
    document.getElementById('mpAddCart').disabled = selectedProductStock < 1;
    document.getElementById('mpCartMessage').textContent = selectedProductStock < 1 ? 'Currently unavailable.' : '';

    menuPop.classList.add('open');
    menuPop.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.getElementById('mpClose').focus();
}

// + button  open popup (stop propagation to avoid double firing)
document.querySelectorAll('.madd').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        openMenuPop(this.closest('.mcard'));
    });
});

// Heart toggle (no popup)
document.querySelectorAll('.mhrt').forEach(function(btn) {
    btn.addEventListener('click', function(e) {
        e.stopPropagation();
        var ico = this.querySelector('i');
        ico.classList.toggle('far');
        ico.classList.toggle('fas');
        this.style.color = ico.classList.contains('fas') ? 'var(--primary)' : '#ccc';
    });
});

// Close popup
document.getElementById('mpClose').addEventListener('click', closeMenuPop);
menuPop.addEventListener('click', function(e) {
    if (e.target === this) closeMenuPop();
});

// Qty +/-
document.getElementById('mpPlus').addEventListener('click', function() {
    if (mpQty < selectedProductStock && mpQty < 20) {
        document.getElementById('mpQnum').textContent = ++mpQty;
    }
});
document.getElementById('mpMinus').addEventListener('click', function() {
    if (mpQty > 1) document.getElementById('mpQnum').textContent = --mpQty;
});

// Add to cart button
document.getElementById('mpAddCart').addEventListener('click', function() {
    var button = this;
    var message = document.getElementById('mpCartMessage');
    button.disabled = true;
    message.textContent = 'Adding to cart...';

    fetch(button.dataset.cartUrl, {
        method: 'POST',
        credentials: 'same-origin',
        headers: {
            'Accept': 'application/json',
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({ product_slug: selectedProductSlug, quantity: mpQty })
    }).then(function(response) {
        return response.json().then(function(data) {
            if (!response.ok) {
                throw new Error(data.errors?.quantity?.[0] || data.message || 'Unable to add this item.');
            }
            return data;
        });
    }).then(function(data) {
        document.querySelectorAll('.cart-count').forEach(function (cartCount) {
            cartCount.textContent = data.count;
            cartCount.closest('a')?.setAttribute('aria-label', 'Shopping cart, ' + data.count + ' ' + (data.count === 1 ? 'item' : 'items'));
        });
        message.textContent = 'Added to your cart.';
        setTimeout(closeMenuPop, 700);
    }).catch(function(error) {
        message.textContent = error.message;
        button.disabled = selectedProductStock < 1;
    });
});
}


var galPop = document.getElementById('galPop');
var galPopReturnFocus = null;
function closeGal() {
    if (!galPop) return;
    var wasOpen = galPop.classList.contains('open');
    galPop.classList.remove('open');
    galPop.setAttribute('aria-hidden', 'true');
    document.body.style.overflow = '';

    if (wasOpen && galPopReturnFocus instanceof HTMLElement) {
        galPopReturnFocus.focus();
        galPopReturnFocus = null;
    }
}

if (galPop) {
var galData = [];
var galIdx = 0;

document.querySelectorAll('.gitem').forEach(function(item) {
    galData.push({
        img: item.getAttribute('data-gimg'),
        title: item.getAttribute('data-gtitle'),
        desc: item.getAttribute('data-gdesc')
    });
    item.addEventListener('click', function() {
        openGal(parseInt(this.getAttribute('data-gi')));
    });
});

function openGal(i) {
    if (!galPop.classList.contains('open')) {
        galPopReturnFocus = document.activeElement;
    }

    galIdx = i;
    var g = galData[i];
    document.getElementById('gpImg').setAttribute('src', g.img);
    document.getElementById('gpTitle').textContent = g.title;
    document.getElementById('gpDesc').innerHTML = g.desc;
    galPop.classList.add('open');
    galPop.setAttribute('aria-hidden', 'false');
    document.body.style.overflow = 'hidden';
    document.getElementById('gpClose').focus();
}

document.getElementById('gpClose').addEventListener('click', closeGal);
galPop.addEventListener('click', function(e) {
    if (e.target === this) closeGal();
});

document.getElementById('gpPrev').addEventListener('click', function() {
    openGal((galIdx - 1 + galData.length) % galData.length);
});
document.getElementById('gpNext').addEventListener('click', function() {
    openGal((galIdx + 1) % galData.length);
});
}

/*  ESC key closes everything */
document.addEventListener('keydown', function(e) {
    var activeDialog = [searchOv, menuPop, galPop].find(function(dialog) {
        return dialog?.classList.contains('open');
    });

    if (activeDialog && e.key === 'Tab') {
        var dialogFocusableElements = Array.from(activeDialog.querySelectorAll(
            'a[href], button:not([disabled]), input:not([disabled]), select:not([disabled]), textarea:not([disabled]), [tabindex]:not([tabindex="-1"])'
        )).filter(function(element) {
            return element.getClientRects().length > 0;
        });
        var firstDialogElement = dialogFocusableElements[0];
        var lastDialogElement = dialogFocusableElements[dialogFocusableElements.length - 1];

        if (firstDialogElement && !activeDialog.contains(document.activeElement)) {
            e.preventDefault();
            firstDialogElement.focus();
        } else if (e.shiftKey && document.activeElement === firstDialogElement) {
            e.preventDefault();
            lastDialogElement.focus();
        } else if (!e.shiftKey && document.activeElement === lastDialogElement) {
            e.preventDefault();
            firstDialogElement.focus();
        }
    }

    if (e.key === 'Escape') {
        closeSearch();
        closeMenuPop();
        closeGal();
    }
});


var motionPreference = window.matchMedia('(prefers-reduced-motion: reduce)');
var feedbackCarousel = null;
var feedbackMotionToggle = document.getElementById('feedbackMotionToggle');
var feedbackPausedByUser = false;

if (document.querySelector('.tesSwiper')) {
    feedbackCarousel = new Swiper('.tesSwiper', {
        slidesPerView: 1,
        spaceBetween: 22,
        loop: !motionPreference.matches,
        autoplay: motionPreference.matches ? false : {
            delay: 5000,
            disableOnInteraction: false,
            pauseOnMouseEnter: true
        },
        pagination: {
            el: '.swiper-pagination',
            clickable: true
        },
        breakpoints: {
            640: {
                slidesPerView: 2
            },
            1024: {
                slidesPerView: 3
            }
        }
    });

    if (feedbackMotionToggle) {
        feedbackMotionToggle.hidden = motionPreference.matches;
        feedbackMotionToggle.addEventListener('click', function() {
            feedbackPausedByUser = !feedbackPausedByUser;

            if (feedbackPausedByUser) {
                feedbackCarousel.autoplay.stop();
            } else {
                feedbackCarousel.autoplay.start();
            }

            var label = feedbackPausedByUser ? 'Resume customer feedback carousel' : 'Pause customer feedback carousel';
            this.setAttribute('aria-pressed', String(feedbackPausedByUser));
            this.setAttribute('aria-label', label);
            this.setAttribute('title', label);
            this.querySelector('i').className = feedbackPausedByUser ? 'fas fa-play' : 'fas fa-pause';
            this.querySelector('.visually-hidden').textContent = label;
        });
    }
}

motionPreference.addEventListener('change', function(event) {
    if (!feedbackCarousel || !feedbackMotionToggle) {
        return;
    }

    feedbackMotionToggle.hidden = event.matches;

    if (event.matches) {
        feedbackCarousel.autoplay.stop();
    } else if (!feedbackPausedByUser) {
        feedbackCarousel.autoplay.start();
    }
});


var cH = 8,
    cM = 45,
    cS = 30;
if (document.getElementById('cdH')) setInterval(function() {
    cS--;
    if (cS < 0) {
        cS = 59;
        cM--;
    }
    if (cM < 0) {
        cM = 59;
        cH--;
    }
    if (cH < 0) {
        cH = 8;
        cM = 45;
        cS = 30;
    }
    document.getElementById('cdH').textContent = String(cH).padStart(2, '0');
    document.getElementById('cdM').textContent = String(cM).padStart(2, '0');
    document.getElementById('cdS').textContent = String(cS).padStart(2, '0');
}, 1000);

/*  NUMBER COUNTER ANIMATION*/
var numAnimated = false;
window.addEventListener('scroll', function() {
    var hero = document.getElementById('hero');
    if (!numAnimated && hero && window.scrollY > hero.offsetHeight - 300) {
        numAnimated = true;
        document.querySelectorAll('.snum').forEach(function(el) {
            var txt = el.textContent;
            var num = parseInt(txt);
            var suf = txt.replace(/[0-9]/g, '');
            if (isNaN(num)) return;
            var start = 0;
            var step = Math.ceil(num / 55);
            var iv = setInterval(function() {
                start += step;
                if (start >= num) {
                    start = num;
                    clearInterval(iv);
                }
                el.textContent = start + suf;
            }, 1400 / 55);
        });
    }
});