<!DOCTYPE html>
<!--[if lt IE 7 ]><html class="ie ie6" lang="{{ str_replace('_', '-', app()->getLocale()) }}"> <![endif]-->
<!--[if IE 7 ]><html class="ie ie7" lang="{{ str_replace('_', '-', app()->getLocale()) }}"> <![endif]-->
<!--[if IE 8 ]><html class="ie ie8" lang="{{ str_replace('_', '-', app()->getLocale()) }}"> <![endif]-->
<!--[if (gte IE 9)|!(IE)]><!-->
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"> <!--<![endif]-->

<head>
    <meta charset="utf-8">
    <!-- Mobile Specific Metas
================================================== -->
    <meta name="viewport" content="width=device-width, initial-scale=1, maximum-scale=1">

    <title>Laravel</title>
    <!-- CSS
  ================================================== -->
  <link rel="stylesheet" href="css/zerogrid.css">
  <link rel="stylesheet" href="css/style.css">
  <link rel="stylesheet" href="css/menu.css">

  <!-- Custom Fonts -->
  <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet" type="text/css">

  <!-- Custom Fonts -->

  <script src="js/jquery.min.js" type="text/javascript"></script>
  <script src="js/script.js"></script>

  <!--[if lt IE 8]>
     <div style=' clear: both; text-align:center; position: relative;'>
       <a href="http://windows.microsoft.com/en-US/internet-explorer/products/ie/home?ocid=ie6_countdown_bannercode">
         <img src="http://storage.ie6countdown.com/assets/100/images/banners/warning_bar_0000_us.jpg" border="0" height="42" width="820" alt="You are using an outdated browser. For a faster, safer browsing experience, upgrade for free today." />
      </a>
    </div>
  <![endif]-->
  <!--[if lt IE 9]>
      <script src="js/html5.js"></script>
      <script src="js/css3-mediaqueries.js"></script>
  <![endif]-->
</head>
<body class="index-page">
    <div class="wrap-body">

    <!--////////////////////////////////////Header-->
    <!---Top Menu--->
    <div id="cssmenu" >
        <ul>
           <li class="active"><a href="index.html"><span>zMountain</span></a></li>
           <li class="has-sub"><a href="#"><span>Category</span></a>
              <ul>
                 <li class="has-sub"><a href="#"><span>Item 1</span></a>
                    <ul>
                       <li><a href="#"><span>Sub Item</span></a></li>
                       <li class="last"><a href="#"><span>Sub Item</span></a></li>
                    </ul>
                 </li>
                 <li class="has-sub"><a href="#"><span>Item 2</span></a>
                    <ul>
                       <li><a href="#"><span>Sub Item</span></a></li>
                       <li class="last"><a href="#"><span>Sub Item</span></a></li>
                    </ul>
                 </li>
              </ul>
           </li>
           <li><a href="archive.html"><span>Archive</span></a></li>
           <li><a href="single.html"><span>About</span></a></li>
           <li class="last"><a href="contact.html"><span>Contact</span></a></li>
           @if (Route::has('login'))

                @auth
                  <li>  <a href="{{ url('/home') }}"
                        class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Home</a>
                  </li>
                        @else
                        <li>
                    <a href="{{ route('login') }}"
                        class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Log
                        in</a>
                        </li>
                    @if (Route::has('register'))
                    <li>
                        <a href="{{ route('register') }}"
                            class="ml-4 font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Register</a>
                    </li>
                            @endif
                @endauth

        @endif

        </ul>
    </div>
    <header id="header">
        <div class="wrap-header" >
            <!---Main Header--->
            <div class="main-header">
                <div class="zerogrid">
                    <div class="row">
                        <div class="hero-heading">
                            <span>zMountain</span>
                            <div class="tl"></div>
                            <div class="tr"></div>
                            <div class="br"></div>
                            <div class="bl"></div>
                        </div>
                        <div class="heading-text">
                            <h2>Make Your Theme</h2>
                            <p>Lorem ipsum dolor sit amet, consetetur sadipscing elitr,<br> sed diam nonumy eirmod tempor </p>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>


    <!--////////////////////////////////////Container-->
    <section id="container">

        <div class="wrap-container">
            <!-----------------content-box-1-------------------->
            <section class="content-box box-1">
                <div class="">
                    <div class="row wrap-box"><!--Start Box-->
                        <div class="header">
                            <h2>How We Work</h2>
                            <p class="intro">Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor <br>invidunt ut labore et dolore magna aliquyam erat, sed diam voluptua.</p>
                        </div>
                        <div class="content">
                            <div id="owl-slide" class="owl-carousel">
                                <div class="item">
                                    <img src="images/12.jpg" />
                                    <div class="carousel-caption">
                                        <div class="carousel-caption-inner">
                                            <p class="carousel-caption-title"><a href="#">How to Take Care for Hair in the Summer</a></p>
                                            <p class="carousel-caption-category"><a href="#" rel="category tag">Wheat</a>,
                                            <a href="#" rel="category tag">Seeds</a>, <a href="#" rel="category tag">Field</a>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="item">
                                    <img src="images/11.jpg" />
                                    <div class="carousel-caption">
                                        <div class="carousel-caption-inner">
                                            <p class="carousel-caption-title"><a href="#">How to Take Care for Hair in the Summer</a></p>
                                            <p class="carousel-caption-category"><a href="#" rel="category tag">Vegetables</a>,
                                            <a href="#" rel="category tag">Potatoes</a>, <a href="#" rel="category tag">Garden</a>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                                <div class="item">
                                    <img src="images/13.jpg" />
                                    <div class="carousel-caption">
                                        <div class="carousel-caption-inner">
                                            <p class="carousel-caption-title"><a href="#">How to Take Care for Hair in the Summer</a></p>
                                            <p class="carousel-caption-category"><a href="#" rel="category tag">Fruit</a>,
                                            <a href="#" rel="category tag">Berries</a>, <a href="#" rel="category tag">Vitamin</a>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-----------------content-box-2-------------------->
            <section class="content-box box-2">
                <div class="zerogrid">
                    <div class="row wrap-box"><!--Start Box-->
                        <div class="column sm-1-2">
                            <div class="wrap-col">
                                <img src="images/about.png" />
                            </div>
                        </div>
                        <div class="column sm-1-2">
                            <div class="wrap-col">
                                <p>Ut volutpat consectetur aliquam. Curabitur auctor in nis ulum ornare. Condimentum fermentum gravida, metus elit vehicula dui. Curabitur auctor in nis ulum ornare. Sed consequat, augue condimentum fermentum. Ut volutpat consectetur aliquam. Curabitur auctor in nis ulum ornare. Condimentum fermentum gravida, metus elit vehicula dui.Ut volutpat consectetur aliquam. Curabitur auctor in nis ulum ornare. Condimentum fermentum gravida, metus elit .Ut volutpat consectetur aliquam. Curabitur auctor in nis ulum ornare. Condimentum fermentum gravida, metus elit vehicula dui. Curabitur auctor in nis ulum ornare. Sed consequat, augue condimentum fermentum computer component and accessory.Ut volutpat consectetur aliquam. Curabitur auctor in nis ulum ornare. Condimentum fermentum gravida, metus elit vehicula dui. Curabitur auctor in nis ulum ornare. Sed consequat, augue condimentum fermentum</p>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-----------------content-box-3-------------------->
            <section class="content-box box-3 boxstyle-2">
                <div class="zerogrid">
                    <div class="row wrap-box"><!--Start Box-->
                        <div class="row clearfix">
                            <div class="column md-1-2 sm-1-2 xs-1-2"><img src="images/11.jpg" alt=""></div>
                            <div class="column md-1-3 sm-1-2 xs-1-2">
                                <a class="button button-skin button-service">Our Service</a>
                                <img src="images/12.jpg" alt="" class="hidden-xs" style="margin: 0 0 0 -80px;">
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-----------------content-box-4-------------------->
            <section class="content-box box-4">
                <div class="zerogrid">
                    <div class="row wrap-box"><!--Start Box-->
                        <div class="header">
                            <h2>Latest News</h2>
                            <p class="intro">Lorem ipsum dolor sit amet, consetetur sadipscing elitr, sed diam nonumy eirmod tempor <br>invidunt ut labore et dolore magna aliquyam erat, sed diam voluptua.</p>
                        </div>
                        <div class="content">
                            <div class="column sm-1-3">
                                <div class="wrap-col">
                                    <div class="box-entry">
                                        <div class="box-entry-inner">
                                            <img src="images/2.jpg" class="img-responsive"/>
                                            <div class="entry-details">
                                                <div class="entry-des">
                                                    <span><a href="#">08th Apr 2017</a></span>
                                                    <h3><a href="#">Make Ahead Super Green Vegan Quinoa Sandwich.</a></h3>
                                                    <p>Nam liber tempor cum soluta nobis eleifend option congue nihil imperdiet doming id quod mazim placerat facer possim assum.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="column sm-1-3">
                                <div class="wrap-col">
                                    <div class="box-entry">
                                        <div class="box-entry-inner">
                                            <img src="images/3.jpg" class="img-responsive"/>
                                            <div class="entry-details">
                                                <div class="entry-des">
                                                    <span><a href="#">08th Apr 2017</a></span>
                                                    <h3><a href="#">Make Ahead Super Green Vegan Quinoa Sandwich.</a></h3>
                                                    <p>Nam liber tempor cum soluta nobis eleifend option congue nihil imperdiet doming id quod mazim placerat facer possim assum.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div class="column sm-1-3">
                                <div class="wrap-col">
                                    <div class="box-entry">
                                        <div class="box-entry-inner">
                                            <img src="images/4.jpg" class="img-responsive"/>
                                            <div class="entry-details">
                                                <div class="entry-des">
                                                    <span><a href="#">08th Apr 2017</a></span>
                                                    <h3><a href="#">Make Ahead Super Green Vegan Quinoa Sandwich.</a></h3>
                                                    <p>Nam liber tempor cum soluta nobis eleifend option congue nihil imperdiet doming id quod mazim placerat facer possim assum.</p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-----------------content-box-5-------------------->
            <section class="content-box box-5 boxstyle-1">
                <div class="zerogrid-full">
                    <div class="row wrap-box"><!--Start Box-->
                        <div class="">
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/1.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">8</div>
                                            <div class="portfolio-month">November</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/2.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">5</div>
                                            <div class="portfolio-month">November</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/3.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">13</div>
                                            <div class="portfolio-month">October</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/4.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">21</div>
                                            <div class="portfolio-month">October</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/5.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">28</div>
                                            <div class="portfolio-month">October</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/6.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">4</div>
                                            <div class="portfolio-month">September</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/7.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">30</div>
                                            <div class="portfolio-month">September</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/8.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">8</div>
                                            <div class="portfolio-month">December</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/9.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">8</div>
                                            <div class="portfolio-month">December</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                            <div class="column lg-1-5 sm-1-3 xs-1-2 portfolio-box">
                                <a class="" href="single.html">
                                    <div class="portfolio-image" style="background-image: url('images/10.jpg')"></div>
                                    <div class="portfolio-caption">
                                        <div class="portfolio-time">
                                            <div class="portfolio-day">8</div>
                                            <div class="portfolio-month">December</div>
                                            <div class="portfolio-year">2016</div>
                                        </div>
                                        <div class="portfolio-details">
                                            <div class="portfolio-title">Listen to Future</div>
                                            <div class="portfolio-cat">Music, Single</div>
                                            <div class="portfolio-comments"><i class="fa fa-comments"></i>0</div>
                                        </div>
                                    </div>
                                </a>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            <!-----------------content-box-6-------------------->
            <section class="content-box box-6 box-style-3">
                <div class="zerogrid">
                <div class="row wrap-box"><!--Start Box-->
                    <div class="">
                        <div class="box-text">
                            <div class="header">
                                <h2>Contact Me</h2>
                                <p class="intro">Nam liber tempor cum soluta nobis eleifend option congue nihil imperdiet doming<br> id quod mazim placerat facer possim assum. </p>
                            </div>
                            <div class="content">
                                <div class="subscribe-form">
                                    <form role="form" id="contactForm" data-toggle="validator">
                                        <div class="row">
                                            <div class="column sm-1-3">
                                                <div class="wrap-col">
                                                    <input type="text" name="name" id="name" placeholder="Enter Your Email" required="required" />
                                                    <div class="help-block with-errors"></div>
                                                </div>
                                            </div>
                                            <div class="column sm-1-3">
                                                <div class="wrap-col">
                                                    <input type="email" name="email" id="email" placeholder="Enter Your Email" required="required" />
                                                    <div class="help-block with-errors"></div>
                                                </div>
                                            </div>
                                            <div class="column sm-1-3">
                                                <div class="wrap-col">
                                                    <input type="text" name="subject" id="subject" placeholder="Enter Your Subject" />
                                                    <div class="help-block with-errors"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="column full">
                                                <div class="wrap-col">
                                                    <textarea id="message" placeholder="Message"></textarea>
                                                    <div class="help-block with-errors"></div>
                                                </div>
                                            </div>
                                        </div>
                                        <div class="row">
                                            <div class="column full">
                                                <div class="wrap-col">
                                                    <button class="button button-skin button-subscribe" type="submit" name="Submit" >Send</button>
                                                    <div id="msgSubmit" class="h3 text-center hidden"></div>
                                                </div>
                                            </div>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                </div>
            </section>

        </div>

    </section>


    <!--////////////////////////////////////Footer-->
    <footer id="footer">
        <div class="zerogrid wrap-footer">
            <div class="row">
                <div class="column sm-2-4 column footer-1">
                    <div class="wrap-col">
                        <h3 class="widget-title">About</h3>
                        <p>Lorem ipsum dolor sit amet, consectetur adipisicing elit, sed do eiusmod tempor incididunt ut labore et dolore magna aliqua. Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
                        <p>Ut enim ad minim veniam, quis nostrud exercitation ullamco laboris nisi ut aliquip ex ea commodo consequat.</p>
                        <ul class="quicklinks">
                            <li><a href="#">Privacy Policy</a></li>
                            <li><a href="#">Terms of Use</a></li>
                        </ul>
                    </div>
                </div>
                <div class="column sm-1-4 column footer-2">
                    <div class="wrap-col">
                        <h3 class="widget-title">Contact Us</h3>
                        <p>Call us:</p>
                        <strong style="font-size: 25px;">0123-456-789</strong>
                        <p>Address:</p>
                        <strong>123, New Lenox Chicago, IL 60606</strong>
                        <p>Email:</p>
                        <strong>info@yoursite.com</strong>
                    </div>
                </div>
                <div class="column sm-1-4 column footer-3">
                    <div class="wrap-col">
                        <h3 class="widget-title">Socials</h3>
                        <ul class="social-buttons">
                            <li><a href="#"><i class="fa fa-twitter"></i></a></li>
                            <li><a href="https://www.facebook.com/ZerothemeDotCom/"><i class="fa fa-facebook"></i></a></li>
                            <li><a href="#"><i class="fa fa-linkedin"></i></a></li>
                            <li><a href="#"><i class="fa fa-pinterest"></i></a></li>
                        </ul>
                    </div>
                </div>
            </div>
            <div class="bottom-footer">
                <div class="copyright">
                    Laravel <a href="#">v{{ Illuminate\Foundation\Application::VERSION }} (PHP v{{ PHP_VERSION }})</a>
                </div>
            </div>
        </div>

    </footer>


        <!-- Google Map -->
        <script src="js/google-map.js"></script>
        <script src="https://maps.googleapis.com/maps/api/js?key=AIzaSyB7V-mAjEzzmP6PCQda8To0ZW_o3UOCVCE&callback=initMap" async defer></script>

        <!-- Owl Carusel JavaScript -->
        <script src="https://cdnjs.cloudflare.com/ajax/libs/owl-carousel/1.3.3/owl.carousel.min.js"></script>
        <script>
        $(document).ready(function() {
          $("#owl-slide").owlCarousel({
            autoplay:true,
            autoplayTimeout:3000,
            loop: true,
            lazyLoad : true,
            items: 1,
            dots: true,
            stagePadding: 300,
            responsive : {
                0 : {stagePadding: 0},
                600 : {stagePadding: 100},
                900 : {stagePadding: 200},
                1199 : {}
            },
          });
        });
        </script>
        <script>
        $(document).ready(function(){
            $(window).resize(function(){
                var width = (window.innerWidth > 0) ? window.innerWidth : screen.width;
                if (width >= '768') {
                    var footerHeight = $('#footer').outerHeight();
                    $('#container').css({'marginBottom': footerHeight + 'px'});
                }else{
                    $('#container').css({'marginBottom': '0px'});
                }
            });
            $(window).resize();
        });
        </script>

        <script type="text/javascript" src="js/validator.min.js"></script>
        <script type="text/javascript" src="js/form-scripts.js"></script>

    </div>
    </body>
<body class="antialiased">
    <div
        class="relative sm:flex sm:justify-center sm:items-center min-h-screen bg-dots-darker bg-center bg-gray-100 dark:bg-dots-lighter dark:bg-gray-900 selection:bg-red-500 selection:text-white">
        @if (Route::has('login'))
            <div class="sm:fixed sm:top-0 sm:right-0 p-6 text-right z-10">
                @auth
                    <a href="{{ url('/home') }}"
                        class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Home</a>
                @else
                    <a href="{{ route('login') }}"
                        class="font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Log
                        in</a>

                    @if (Route::has('register'))
                        <a href="{{ route('register') }}"
                            class="ml-4 font-semibold text-gray-600 hover:text-gray-900 dark:text-gray-400 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Register</a>
                    @endif
                @endauth
            </div>
        @endif

        <div class="max-w-7xl mx-auto p-6 lg:p-8">
            <div class="flex justify-center">
                <svg viewBox="0 0 62 65" fill="none" xmlns="http://www.w3.org/2000/svg"
                    class="h-16 w-auto bg-gray-100 dark:bg-gray-900">
                    <path
                        d="M61.8548 14.6253C61.8778 14.7102 61.8895 14.7978 61.8897 14.8858V28.5615C61.8898 28.737 61.8434 28.9095 61.7554 29.0614C61.6675 29.2132 61.5409 29.3392 61.3887 29.4265L49.9104 36.0351V49.1337C49.9104 49.4902 49.7209 49.8192 49.4118 49.9987L25.4519 63.7916C25.3971 63.8227 25.3372 63.8427 25.2774 63.8639C25.255 63.8714 25.2338 63.8851 25.2101 63.8913C25.0426 63.9354 24.8666 63.9354 24.6991 63.8913C24.6716 63.8838 24.6467 63.8689 24.6205 63.8589C24.5657 63.8389 24.5084 63.8215 24.456 63.7916L0.501061 49.9987C0.348882 49.9113 0.222437 49.7853 0.134469 49.6334C0.0465019 49.4816 0.000120578 49.3092 0 49.1337L0 8.10652C0 8.01678 0.0124642 7.92953 0.0348998 7.84477C0.0423783 7.8161 0.0598282 7.78993 0.0697995 7.76126C0.0884958 7.70891 0.105946 7.65531 0.133367 7.6067C0.152063 7.5743 0.179485 7.54812 0.20192 7.51821C0.230588 7.47832 0.256763 7.43719 0.290416 7.40229C0.319084 7.37362 0.356476 7.35243 0.388883 7.32751C0.425029 7.29759 0.457436 7.26518 0.498568 7.2415L12.4779 0.345059C12.6296 0.257786 12.8015 0.211853 12.9765 0.211853C13.1515 0.211853 13.3234 0.257786 13.475 0.345059L25.4531 7.2415H25.4556C25.4955 7.26643 25.5292 7.29759 25.5653 7.32626C25.5977 7.35119 25.6339 7.37362 25.6625 7.40104C25.6974 7.43719 25.7224 7.47832 25.7523 7.51821C25.7735 7.54812 25.8021 7.5743 25.8196 7.6067C25.8483 7.65656 25.8645 7.70891 25.8844 7.76126C25.8944 7.78993 25.9118 7.8161 25.9193 7.84602C25.9423 7.93096 25.954 8.01853 25.9542 8.10652V33.7317L35.9355 27.9844V14.8846C35.9355 14.7973 35.948 14.7088 35.9704 14.6253C35.9792 14.5954 35.9954 14.5692 36.0053 14.5405C36.0253 14.4882 36.0427 14.4346 36.0702 14.386C36.0888 14.3536 36.1163 14.3274 36.1375 14.2975C36.1674 14.2576 36.1923 14.2165 36.2272 14.1816C36.2559 14.1529 36.292 14.1317 36.3244 14.1068C36.3618 14.0769 36.3942 14.0445 36.4341 14.0208L48.4147 7.12434C48.5663 7.03694 48.7383 6.99094 48.9133 6.99094C49.0883 6.99094 49.2602 7.03694 49.4118 7.12434L61.3899 14.0208C61.4323 14.0457 61.4647 14.0769 61.5021 14.1055C61.5333 14.1305 61.5694 14.1529 61.5981 14.1803C61.633 14.2165 61.6579 14.2576 61.6878 14.2975C61.7103 14.3274 61.7377 14.3536 61.7551 14.386C61.7838 14.4346 61.8 14.4882 61.8199 14.5405C61.8312 14.5692 61.8474 14.5954 61.8548 14.6253ZM59.893 27.9844V16.6121L55.7013 19.0252L49.9104 22.3593V33.7317L59.8942 27.9844H59.893ZM47.9149 48.5566V37.1768L42.2187 40.4299L25.953 49.7133V61.2003L47.9149 48.5566ZM1.99677 9.83281V48.5566L23.9562 61.199V49.7145L12.4841 43.2219L12.4804 43.2194L12.4754 43.2169C12.4368 43.1945 12.4044 43.1621 12.3682 43.1347C12.3371 43.1097 12.3009 43.0898 12.2735 43.0624L12.271 43.0586C12.2386 43.0275 12.2162 42.9888 12.1887 42.9539C12.1638 42.9203 12.1339 42.8916 12.114 42.8567L12.1127 42.853C12.0903 42.8156 12.0766 42.7707 12.0604 42.7283C12.0442 42.6909 12.023 42.656 12.013 42.6161C12.0005 42.5688 11.998 42.5177 11.9931 42.4691C11.9881 42.4317 11.9781 42.3943 11.9781 42.3569V15.5801L6.18848 12.2446L1.99677 9.83281ZM12.9777 2.36177L2.99764 8.10652L12.9752 13.8513L22.9541 8.10527L12.9752 2.36177H12.9777ZM18.1678 38.2138L23.9574 34.8809V9.83281L19.7657 12.2459L13.9749 15.5801V40.6281L18.1678 38.2138ZM48.9133 9.14105L38.9344 14.8858L48.9133 20.6305L58.8909 14.8846L48.9133 9.14105ZM47.9149 22.3593L42.124 19.0252L37.9323 16.6121V27.9844L43.7219 31.3174L47.9149 33.7317V22.3593ZM24.9533 47.987L39.59 39.631L46.9065 35.4555L36.9352 29.7145L25.4544 36.3242L14.9907 42.3482L24.9533 47.987Z"
                        fill="#FF2D20" />
                </svg>
            </div>

            <div class="mt-16">
                <div class="grid grid-cols-1 md:grid-cols-2 gap-6 lg:gap-8">
                    <a href="https://laravel.com/docs"
                        class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                        <div>
                            <div
                                class="h-16 w-16 bg-red-50 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" class="w-7 h-7 stroke-red-500">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 6.042A8.967 8.967 0 006 3.75c-1.052 0-2.062.18-3 .512v14.25A8.987 8.987 0 016 18c2.305 0 4.408.867 6 2.292m0-14.25a8.966 8.966 0 016-2.292c1.052 0 2.062.18 3 .512v14.25A8.987 8.987 0 0018 18a8.967 8.967 0 00-6 2.292m0-14.25v14.25" />
                                </svg>
                            </div>

                            <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">Documentation</h2>

                            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                Laravel has wonderful documentation covering every aspect of the framework. Whether you
                                are a newcomer or have prior experience with Laravel, we recommend reading our
                                documentation from beginning to end.
                            </p>
                        </div>

                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            class="self-center shrink-0 stroke-red-500 w-6 h-6 mx-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                        </svg>
                    </a>

                    <a href="https://laracasts.com"
                        class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                        <div>
                            <div
                                class="h-16 w-16 bg-red-50 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" class="w-7 h-7 stroke-red-500">
                                    <path stroke-linecap="round"
                                        d="M15.75 10.5l4.72-4.72a.75.75 0 011.28.53v11.38a.75.75 0 01-1.28.53l-4.72-4.72M4.5 18.75h9a2.25 2.25 0 002.25-2.25v-9a2.25 2.25 0 00-2.25-2.25h-9A2.25 2.25 0 002.25 7.5v9a2.25 2.25 0 002.25 2.25z" />
                                </svg>
                            </div>

                            <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">Laracasts</h2>

                            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                Laracasts offers thousands of video tutorials on Laravel, PHP, and JavaScript
                                development. Check them out, see for yourself, and massively level up your development
                                skills in the process.
                            </p>
                        </div>

                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                            class="self-center shrink-0 stroke-red-500 w-6 h-6 mx-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                        </svg>
                    </a>

                    <a href="https://laravel-news.com"
                        class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                        <div>
                            <div
                                class="h-16 w-16 bg-red-50 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" class="w-7 h-7 stroke-red-500">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M12 7.5h1.5m-1.5 3h1.5m-7.5 3h7.5m-7.5 3h7.5m3-9h3.375c.621 0 1.125.504 1.125 1.125V18a2.25 2.25 0 01-2.25 2.25M16.5 7.5V18a2.25 2.25 0 002.25 2.25M16.5 7.5V4.875c0-.621-.504-1.125-1.125-1.125H4.125C3.504 3.75 3 4.254 3 4.875V18a2.25 2.25 0 002.25 2.25h13.5M6 7.5h3v3H6v-3z" />
                                </svg>
                            </div>

                            <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">Laravel News</h2>

                            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                Laravel News is a community driven portal and newsletter aggregating all of the latest
                                and most important news in the Laravel ecosystem, including new package releases and
                                tutorials.
                            </p>
                        </div>

                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                            stroke-width="1.5" class="self-center shrink-0 stroke-red-500 w-6 h-6 mx-6">
                            <path stroke-linecap="round" stroke-linejoin="round"
                                d="M4.5 12h15m0 0l-6.75-6.75M19.5 12l-6.75 6.75" />
                        </svg>
                    </a>

                    <div
                        class="scale-100 p-6 bg-white dark:bg-gray-800/50 dark:bg-gradient-to-bl from-gray-700/50 via-transparent dark:ring-1 dark:ring-inset dark:ring-white/5 rounded-lg shadow-2xl shadow-gray-500/20 dark:shadow-none flex motion-safe:hover:scale-[1.01] transition-all duration-250 focus:outline focus:outline-2 focus:outline-red-500">
                        <div>
                            <div
                                class="h-16 w-16 bg-red-50 dark:bg-red-800/20 flex items-center justify-center rounded-full">
                                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                    stroke-width="1.5" class="w-7 h-7 stroke-red-500">
                                    <path stroke-linecap="round" stroke-linejoin="round"
                                        d="M6.115 5.19l.319 1.913A6 6 0 008.11 10.36L9.75 12l-.387.775c-.217.433-.132.956.21 1.298l1.348 1.348c.21.21.329.497.329.795v1.089c0 .426.24.815.622 1.006l.153.076c.433.217.956.132 1.298-.21l.723-.723a8.7 8.7 0 002.288-4.042 1.087 1.087 0 00-.358-1.099l-1.33-1.108c-.251-.21-.582-.299-.905-.245l-1.17.195a1.125 1.125 0 01-.98-.314l-.295-.295a1.125 1.125 0 010-1.591l.13-.132a1.125 1.125 0 011.3-.21l.603.302a.809.809 0 001.086-1.086L14.25 7.5l1.256-.837a4.5 4.5 0 001.528-1.732l.146-.292M6.115 5.19A9 9 0 1017.18 4.64M6.115 5.19A8.965 8.965 0 0112 3c1.929 0 3.716.607 5.18 1.64" />
                                </svg>
                            </div>

                            <h2 class="mt-6 text-xl font-semibold text-gray-900 dark:text-white">Vibrant Ecosystem</h2>

                            <p class="mt-4 text-gray-500 dark:text-gray-400 text-sm leading-relaxed">
                                Laravel's robust library of first-party tools and libraries, such as <a
                                    href="https://forge.laravel.com"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Forge</a>,
                                <a href="https://vapor.laravel.com"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Vapor</a>,
                                <a href="https://nova.laravel.com"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Nova</a>,
                                and <a href="https://envoyer.io"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Envoyer</a>
                                help you take your projects to the next level. Pair them with powerful open source
                                libraries like <a href="https://laravel.com/docs/billing"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Cashier</a>,
                                <a href="https://laravel.com/docs/dusk"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Dusk</a>,
                                <a href="https://laravel.com/docs/broadcasting"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Echo</a>,
                                <a href="https://laravel.com/docs/horizon"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Horizon</a>,
                                <a href="https://laravel.com/docs/sanctum"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Sanctum</a>,
                                <a href="https://laravel.com/docs/telescope"
                                    class="underline hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">Telescope</a>,
                                and more.
                            </p>
                        </div>
                    </div>
                </div>
            </div>

            <div class="flex justify-center mt-16 px-0 sm:items-center sm:justify-between">
                <div class="text-center text-sm text-gray-500 dark:text-gray-400 sm:text-left">
                    <div class="flex items-center gap-4">
                        <a href="https://github.com/sponsors/taylorotwell"
                            class="group inline-flex items-center hover:text-gray-700 dark:hover:text-white focus:outline focus:outline-2 focus:rounded-sm focus:outline-red-500">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                stroke-width="1.5"
                                class="-mt-px mr-1 w-5 h-5 stroke-gray-400 dark:stroke-gray-600 group-hover:stroke-gray-600 dark:group-hover:stroke-gray-400">
                                <path stroke-linecap="round" stroke-linejoin="round"
                                    d="M21 8.25c0-2.485-2.099-4.5-4.688-4.5-1.935 0-3.597 1.126-4.312 2.733-.715-1.607-2.377-2.733-4.313-2.733C5.1 3.75 3 5.765 3 8.25c0 7.22 9 12 9 12s9-4.78 9-12z" />
                            </svg>
                            Sponsor
                        </a>
                    </div>
                </div>

                <div class="ml-4 text-center text-sm text-gray-500 dark:text-gray-400 sm:text-right sm:ml-0">
                    Laravel v{{ Illuminate\Foundation\Application::VERSION }} (PHP v{{ PHP_VERSION }})
                </div>
            </div>
        </div>
    </div>
</body>

</html>
