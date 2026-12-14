 		<meta charset="utf-8" />
        <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no" />
        <meta name="description" content="" />
        <meta name="author" content="" />
        <title><?php echo $_SESSION['system']['name'] ?></title>
        <!-- Favicon-->
        <link rel="icon" type="image/x-icon" href="assets/img/favicon.ico" />
        <!-- Font Awesome icons (free version)-->
        <script src="https://use.fontawesome.com/releases/v5.13.0/js/all.js" crossorigin="anonymous"></script>
        <!-- Google fonts-->
        <link href="https://fonts.googleapis.com/css?family=Merriweather+Sans:400,700" rel="stylesheet" />
        <link href="https://fonts.googleapis.com/css?family=Merriweather:400,300,300italic,400italic,700,700italic" rel="stylesheet" type="text/css" />
        <!-- Third party plugin CSS-->
        <link href="admin/assets/css/jquery.datetimepicker.min.css" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/magnific-popup.js/1.1.0/magnific-popup.min.css" rel="stylesheet" />
        <!-- Bootstrap CSS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <!-- Core theme CSS -->
        <link href="admin/assets/vendor/bootstrap-datepicker/css/bootstrap-datepicker.css" rel="stylesheet" />
        <link href="css/styles.css" rel="stylesheet" />
        <link type="text/css" rel="stylesheet" href="admin/assets/css/jquery-te-1.4.0.css">

         <link href="admin/assets/css/select2.min.css" rel="stylesheet">

        <!-- jQuery (load first) -->
        <script src="https://code.jquery.com/jquery-3.6.4.min.js"></script>
        
        <!-- Bootstrap 5.2.3 CSS & JS -->
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/css/bootstrap.min.css" rel="stylesheet">
        <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.2.3/dist/js/bootstrap.bundle.min.js"></script>
        
        <!-- Other JS libraries -->
        <script src="admin/assets/vendor/bootstrap-datepicker/js/bootstrap-datepicker.js"></script>
        <script type="text/javascript" src="admin/assets/js/select2.min.js"></script>
        <script type="text/javascript" src="admin/assets/js/jquery.datetimepicker.full.min.js"></script>
        <script type="text/javascript" src="admin/assets/js/jquery-te-1.4.0.min.js" charset="utf-8"></script>

        <!-- Initialize Bootstrap components -->
        <script>
        // Use jQuery's document.ready instead of DOMContentLoaded
        $(document).ready(function() {
            // Manually handle dropdown toggle
            $('.dropdown-toggle').on('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                var $dropdown = $(this).closest('.dropdown');
                var $menu = $dropdown.find('.dropdown-menu');
                
                // Close all other open dropdowns
                $('.dropdown-menu').not($menu).removeClass('show');
                
                // Toggle the current dropdown
                $menu.toggleClass('show');
                
                // Close dropdown when clicking outside
                $(document).on('click', function closeDropdown(e) {
                    if (!$dropdown.is(e.target) && $dropdown.has(e.target).length === 0) {
                        $menu.removeClass('show');
                        $(document).off('click', closeDropdown);
                    }
                });
            });
        });
        </script>
