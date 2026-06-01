// -----------------------------

//   js index
/* =================== */
/*  
    

    

*/
// -----------------------------


(function($) {
    "use strict";



    /*---------------------
    preloader
    --------------------- */

    $(window).on('load', function() {
        $('#preloader').fadeOut('slow', function() { $(this).remove(); });
    });


    /*----------------------------
     jQuery MeanMenu
    ------------------------------ */
    $('nav#dropdown').meanmenu();

    /*-----------------
    meanmenu 
    -----------------*/
    $('nav#main-mobile_menu_active').meanmenu({
        meanScreenWidth: "991",
        meanMenuContainer: '.menu'
    });

    /*------------------------
    meanmenu-remove-class
    ------------------------*/
    $(window).on('resize', function() {
        var wWidth = $(this).width();

        if (wWidth < 991) {
            // removing class
            $('.menu-dropdown').addClass('m-d-removed');
            $('.m-d-removed').removeClass('menu-dropdown');

            $('.thidlevel-menu').addClass('t-h-m-removed');
            $('.t-h-m-removed').removeClass('thidlevel-menu');
        }
        else{
            // adding class
            $('.m-d-removed').addClass('menu-dropdown');
            $('.menu-dropdown').removeClass('m-d-removed');

            $('.thidlevel-menu').removeClass('t-h-m-removed');
            $('.t-h-m-removed').addClass('thidlevel-menu');
        }
    }).resize();

    /*---------------------
    smooth scroll
    --------------------- */
    $('.smoothscroll').on('click', function(e) {
        e.preventDefault();
        var target = this.hash;

        $('html, body').stop().animate({
            'scrollTop': $(target).offset().top - 70
        }, 700);
    });


    /*-----------------
    sticky-home-1
    -----------------*/
    $(window).on('scroll', function() {
        if ($(window).scrollTop() > 117) {
            $('.menu-section').addClass('navbar-fixed-top');
        } else {
            $('.menu-section').removeClass('navbar-fixed-top');
        }
    });

    /*-----------------
    scroll-up
    -----------------*/
    $.scrollUp({
        scrollText: '<i class="fa fa-arrow-up" aria-hidden="true"></i>',
        easingType: 'linear',
        scrollSpeed: 500,
        animation: 'fade'
    });

    /*------------------------------
         counter
    ------------------------------ */
    $('.counter-up').counterUp();


    /*---------------------
    countdown
    --------------------- */
    $('[data-countdown]').each(function() {
        var $this = $(this),
            finalDate = $(this).data('countdown');
        $this.countdown(finalDate, function(event) {
            $this.html(event.strftime('<span class="cdown days"><span class="time-count">%-D</span> <p>Days</p></span> <span class="cdown hour"><span class="time-count">%-H</span> <p>Hour</p></span> <span class="cdown minutes"><span class="time-count">%M</span> <p>Min</p></span> <span class="cdown second"> <span><span class="time-count">%S</span> <p>Sec</p></span>'));
        });
    });

    /*-----------------------
    home 1 slider
    -----------------------*/
    $('#home_slider').nivoSlider({
        directionNav: true,
        animSpeed: 2000,
        slices: 18,
        pauseTime: 5000,
        pauseOnHover: false,
        controlNav: false,
        prevText: '<i class="fa fa-arrow-left nivo-prev-icon"></i>',
        nextText: '<i class="fa fa-arrow-right nivo-next-icon"></i>'
    });

    /*--------------------------
    project-mix
    ------------------------- */
    $('#projects-mix').mixItUp();


    /*--------------------------
    all-project-mix
    ------------------------- */
    $('.all-projects-block').mixItUp();

    /*---------------------
    fancybox
    --------------------- */
    $('[data-fancybox]').fancybox({
        image: {
            protect: true
        }
    });


    /*---------------------
    about-accordion
    --------------------- */
    var acc = document.getElementsByClassName("accordion");
    var i;

    for (i = 0; i < acc.length; i++) {
        acc[i].onclick = function() {
            this.classList.toggle("active");
            this.nextElementSibling.classList.toggle("show");
        }
    }

    /*---------------------
    team-caousel
    --------------------- */
    function h1_team_caousel() {
        var owl = $(".team-caousel");
        owl.owlCarousel({
            loop: true,
            margin: 0,
            responsiveClass: true,
            navigation: true,
            navText: ["<i class='fa fa-long-arrow-left'></i>prev", "next<i class='fa fa-long-arrow-right'></i>"],
            nav: true,
            items: 4,
            smartSpeed: 2000,
            dots: true,
            autoplay: true,
            autoplayTimeout: 4000,
            center: false,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 1
                },
                768: {
                    items: 3
                }
				,
                1000: {
                    items: 4
                }
            }
        });
    }
    h1_team_caousel();

    /*---------------------
    testimonial-caousel
    --------------------- */
    function h1_testimonial_caousel() {
        var owl = $(".testimonial-caousel");
        owl.owlCarousel({
            loop: true,
            margin: 20,
            responsiveClass: true,
            navigation: true,
            navText: ["<i class='fa fa-angle-left'></i>", "<i class='fa fa-angle-right'></i>"],
            nav: true,
            items: 1,
            smartSpeed: 2000,
            dots: true,
            autoplay: true,
            autoplayTimeout: 4000,
            center: false,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 1
                },
                760: {
                    items: 1
                }
            }
        });
    }
    h1_testimonial_caousel();

    /*---------------------
    our-partners-carousel
    --------------------- */
    function brand_carousel() {
        var owl = $(".our-partners-carousel");
        owl.owlCarousel({
            loop: true,
            margin: 20,
            responsiveClass: true,
            navigation: true,
            navText: ["<i class='fa fa-angle-left'></i>", "<i class='fa fa-angle-right'></i>"],
            nav: true,
            items: 5,
            smartSpeed: 2000,
            dots: true,
            autoplay: true,
            autoplayTimeout: 4000,
            center: false,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 3
                },
                760: {
                    items: 3
                },
                1024: {
                    items: 5
                }
            }
        });
    }
    brand_carousel();


    /*---------------------
    client-feedback-carousel
    --------------------- */
    function client_feedback_carousel() {
        var owl = $(".client-feedback-carousel");
        owl.owlCarousel({
            loop: true,
            margin: 20,
            responsiveClass: true,
            navigation: true,
            navText: ["<i class='fa fa-angle-left'></i>", "<i class='fa fa-angle-right'></i>"],
            nav: true,
            items: 1,
            smartSpeed: 2000,
            dots: true,
            autoplay: true,
            autoplayTimeout: 4000,
            center: false,
            responsive: {
                0: {
                    items: 1
                },
                480: {
                    items: 1
                },
                760: {
                    items: 1
                },
                1024: {
                    items: 1
                }
            }
        });
    }
    client_feedback_carousel();


    /*------------------------------
        datepicker
    ------------------------------ */
    $("#datepicker").datepicker();


    /*---------------------
    // Ajax Contact Form
    --------------------- */

    $('.contact-form-message').hide();
    $('form#cf input#submit').on('click', function() {
        var fname = $('#fname').val();
        var subject = $('#subject').val();
        var email = $('#email').val();
        var msg = $('#msg').val();
        var regex = /^([a-zA-Z0-9_.+-])+\@(([a-zA-Z0-9-])+\.)+([a-zA-Z0-9]{2,4})+$/;

        if (!regex.test(email)) {
            alert('Please enter valid email');
            return false;
        }

        fname = $.trim(fname);
        subject = $.trim(subject);
        email = $.trim(email);
        msg = $.trim(msg);

        if (fname != '' && email != '' && msg != '') {
            var values = "fname=" + fname + "&subject=" + subject + "&email=" + email + " &msg=" + msg;
            $.ajax({
                type: "POST",
                url: "",
                data: values,
                success: function() {
                    $('#fname').val('');
                    $('#subject').val('');
                    $('#email').val('');
                    $('#msg').val('');

                    $('.contact-form-message').fadeIn().html('<div class="alert alert-success"><strong>Success!</strong> Email has been sent successfully.</div>');
                    setTimeout(function() {
                        $('.contact-form-message').fadeOut('slow');
                    }, 4000);
                }
            });
        } else {
            $('.contact-form-message').fadeIn().html('<div class="alert alert-danger"><strong>Warning!</strong> Please fillup the informations correctly.</div>')
        }
        return false;
    });



}(jQuery));