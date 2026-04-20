<?php
session_start();
require_once 'config.php';

$message = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $msg = trim($_POST['message']);

    if (!empty($name) && !empty($email) && !empty($msg)) {
        try {
            $stmt = $pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
            if ($stmt->execute([$name, $email, $msg])) {
                $message = "<div class='bg-green-50 border-l-4 border-green-500 text-green-700 p-4 rounded shadow-sm mb-6'>Thank you, $name! Your message has been sent successfully. We will get back to you soon.</div>";
            }
        } catch (PDOException $e) {
            $message = "<div class='bg-red-50 border-l-4 border-red-500 text-red-700 p-4 rounded shadow-sm mb-6'>Oops! Something went wrong. Please try again later.</div>";
        }
    }
}

include 'includes/header.php';
?>

<div class="bg-gray-50 py-16">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
        <div class="bg-white rounded-3xl shadow-xl overflow-hidden flex flex-col lg:flex-row">
            
            <!-- Contact Info Sidebar -->
            <div class="bg-orange-600 w-full lg:w-1/3 p-10 text-white flex flex-col justify-between">
                <div>
                    <h2 class="text-3xl font-extrabold mb-4">Get in Touch</h2>
                    <p class="text-orange-100 mb-8">Have inquiries, recipe requests, or feedback? Fill out the form and our culinary team will reach out to you.</p>
                    
                    <div class="space-y-6">
                        <div class="flex items-center">
                            <i class="fa-solid fa-location-dot text-xl w-8 text-orange-200"></i>
                            <span>123 Culinary Ave, Foodie City, FC 90210</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fa-solid fa-phone text-xl w-8 text-orange-200"></i>
                            <span>+1 (555) 123-4567</span>
                        </div>
                        <div class="flex items-center">
                            <i class="fa-solid fa-envelope text-xl w-8 text-orange-200"></i>
                            <span>hello@foodfusion.com</span>
                        </div>
                    </div>
                </div>
                
                <div class="mt-12 flex space-x-4">
                    <a href="#" class="bg-orange-700 hover:bg-orange-800 p-3 rounded-full transition"><i class="fa-brands fa-facebook-f w-5 text-center"></i></a>
                    <a href="#" class="bg-orange-700 hover:bg-orange-800 p-3 rounded-full transition"><i class="fa-brands fa-twitter w-5 text-center"></i></a>
                    <a href="#" class="bg-orange-700 hover:bg-orange-800 p-3 rounded-full transition"><i class="fa-brands fa-instagram w-5 text-center"></i></a>
                </div>
            </div>

            <!-- Contact Form -->
            <div class="w-full lg:w-2/3 p-10 lg:p-16">
                <h3 class="text-2xl font-bold text-gray-900 mb-6">Send us a Message</h3>
                
                <?= $message ?>

                <form action="contact.php" method="POST" class="space-y-6">
                    <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Your Name</label>
                            <input type="text" name="name" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                        </div>
                        <div>
                            <label class="block text-sm font-medium text-gray-700 mb-1">Email Address</label>
                            <input type="email" name="email" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                        </div>
                    </div>
                    
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Message / Recipe Request</label>
                        <textarea name="message" rows="5" required class="w-full px-4 py-3 border border-gray-300 rounded-lg focus:ring-2 focus:ring-orange-500 outline-none bg-gray-50 focus:bg-white transition"></textarea>
                    </div>

                    <button type="submit" class="bg-gray-900 text-white font-bold py-3 px-8 rounded-lg hover:bg-black transition shadow-lg transform hover:-translate-y-0.5">Send Message</button>
                </form>
            </div>

        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>