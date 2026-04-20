<?php
session_start();
include 'includes/header.php';
?>

<div class="bg-white min-h-screen py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-extrabold text-gray-900 mb-4">Privacy Policy</h1>
            <p class="text-gray-500">Last updated: October <?= date("Y") ?></p>
        </div>

        <div class="prose max-w-none text-gray-600 space-y-8">
            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">1. Information We Collect</h2>
                <p>When you register for a FoodFusion account, we collect personal information such as your First Name, Last Name, and Email Address. We also securely encrypt and store your password. If you use our Community Cookbook, we store the recipes, images, and comments you submit to the platform.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">2. How We Use Your Information</h2>
                <p>We use your information to operate, maintain, and provide the features of the FoodFusion website. This includes customizing your dashboard, securing your account against unauthorized access (such as our 3-attempt lockout feature), and allowing you to interact with other users via comments and recipe sharing.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">3. Data Security</h2>
                <p>Security is our priority. We implement a variety of security measures to maintain the safety of your personal information. Your passwords are encrypted using strong hashing algorithms (BCRYPT), and our database relies on prepared statements to prevent SQL injection attacks.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">4. Cookies</h2>
                <p>We use cookies to enhance your experience. A cookie is a small text file stored on your device that helps us remember your login sessions and preferences. By clicking "Accept" on our cookie banner, you consent to our use of these tracking technologies.</p>
            </section>
            
            <div class="mt-12 p-6 bg-orange-50 rounded-xl border border-orange-100 text-center">
                <h3 class="font-bold text-gray-900 mb-2">Questions about your privacy?</h3>
                <p class="mb-4">Reach out to our data protection team.</p>
                <a href="contact.php" class="text-orange-600 font-bold hover:underline">Contact Us &rarr;</a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>