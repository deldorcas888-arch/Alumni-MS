 <!-- Masthead-->
        <header class="masthead">
            <div class="container h-100">
                <div class="row h-100 align-items-center justify-content-center text-center">
                    <div class="col-lg-10 align-self-end mb-4" style="background: #0000002e;">
                    	 <h1 class="text-uppercase text-white font-weight-bold">About Us</h1>
                        <hr class="divider my-4" />
                    </div>
                    
                </div>
            </div>
        </header>

    <section class="page-section">
        <div class="container">
            <?php 
            // Check if system info exists in session and has about_content
            if (isset($_SESSION['system']) && is_array($_SESSION['system']) && 
                isset($_SESSION['system']['about_content']) && !empty($_SESSION['system']['about_content'])) {
                echo html_entity_decode($_SESSION['system']['about_content']);
            } else {
                // Fallback content if no about content is set
                ?>
                <div class="text-center">
                    <h2 class="mb-4">Welcome to UNREConnect</h2>
                    <p class="lead">
                        The University of Natural Resources and Environment Alumni Portal connects graduates, 
                        faculty, and students in a vibrant community of professionals.
                    </p>
                    <p>
                        This is the official alumni platform for UNRE, where you can reconnect with classmates, 
                        explore job opportunities, and stay updated with university events and news.
                    </p>
                    <p>
                        For more information, please contact the alumni office.
                    </p>
                </div>
                <?php
            }
            ?>        
        </div>
    </section>