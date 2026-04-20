<?php
session_start();
include 'includes/header.php';
?>

<div class="bg-white min-h-screen py-16">
    <div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="text-center mb-12">
            <h1 class="text-4xl font-extrabold text-gray-900 mb-4">Cookie Policy</h1>
            <p class="text-gray-500">Last updated: October <?= date("Y") ?></p>
        </div>

        <div class="prose max-w-none text-gray-600 space-y-8">
            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">1. What Are Cookies?</h2>
                <p>Cookies are small text files that are placed on your computer or mobile device when you visit a website. They are widely used to make websites work more efficiently and provide information to the owners of the site. At FoodFusion, we use cookies to ensure you get the best experience on our platform.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">2. How We Use Cookies</h2>
                <p>We use cookies primarily for <strong>Authentication and Security</strong>. When you log into your FoodFusion account, a secure session cookie is generated to keep you logged in as you navigate between recipes, the community cookbook, and your profile. Without these cookies, you would need to log in on every single page.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">3. Cookie Consent Banner</h2>
                <p>In compliance with international privacy standards, we display a cookie consent banner at the bottom of the screen when you first visit our site. Once you click "Accept & Close," a preference marker is stored in your browser's local storage so we know not to show you the banner again on future visits.</p>
            </section>

            <section>
                <h2 class="text-2xl font-bold text-gray-900 mb-3">4. Managing Your Cookies</h2>
                <p>You have the right to decide whether to accept or reject cookies. You can set or amend your web browser controls to accept or refuse cookies. If you choose to reject cookies, you may still use our website, but your access to some functionality and areas of our website (such as logging in or uploading recipes) will be restricted.</p>
            </section>
            
            <div class="mt-12 p-6 bg-orange-50 rounded-xl border border-orange-100 text-center">
                <h3 class="font-bold text-gray-900 mb-2">Need more clarification?</h3>
                <p class="mb-4">Read our full Privacy Policy or contact our support team.</p>
                <div class="flex justify-center gap-4">
                    <a href="privacy.php" class="text-orange-600 font-bold hover:underline">Privacy Policy</a>
                    <span class="text-gray-300">|</span>
                    <a href="contact.php" class="text-orange-600 font-bold hover:underline">Contact Us</a>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>