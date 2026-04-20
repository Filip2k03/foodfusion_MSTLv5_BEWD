</main>
    <!-- End Main Content Wrapper -->

    <!-- Modals (Task 4: "Sign up Now" Pop-up) -->
    <!-- Signup Modal -->
    <div id="signupModal" class="modal fixed inset-0 bg-gray-900/80 backdrop-blur-md z-[9999] items-center justify-center overflow-y-auto py-10 hidden">
        <div class="bg-white p-8 rounded-3xl shadow-2xl w-full max-w-md relative m-auto mx-4 sm:mx-auto transform transition-all">
            <button type="button" onclick="closeModal('signupModal')" class="absolute top-5 right-5 text-gray-400 hover:text-gray-800 transition bg-gray-100 hover:bg-gray-200 rounded-full w-8 h-8 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
            
            <div class="text-center mb-8 mt-2">
                <div class="w-16 h-16 bg-orange-100 text-orange-600 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl border-2 border-orange-200 shadow-sm">
                    <i class="fa-solid fa-user-plus"></i>
                </div>
                <h2 class="text-3xl font-extrabold text-gray-900">Join FoodFusion</h2>
                <p class="text-gray-500 text-sm mt-2">Create an account to share and save recipes!</p>
            </div>

            <form id="registerForm" onsubmit="handleAuth(event, 'register')">
                <input type="hidden" name="action" value="register">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mb-4">
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">First Name</label>
                        <input type="text" name="first_name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                    </div>
                    <div>
                        <label class="block text-sm font-bold text-gray-700 mb-1.5">Last Name</label>
                        <input type="text" name="last_name" required class="w-full px-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                    </div>
                </div>
                <div class="mb-4">
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <input type="email" name="email" required class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                        <i class="fa-regular fa-envelope absolute left-4 top-3.5 text-gray-400 text-lg"></i>
                    </div>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" name="password" required class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-orange-500 focus:border-orange-500 outline-none bg-gray-50 focus:bg-white transition">
                        <i class="fa-solid fa-lock absolute left-4 top-3.5 text-gray-400 text-lg"></i>
                    </div>
                </div>
                <button type="submit" class="w-full bg-orange-600 text-white font-bold py-3.5 rounded-xl hover:bg-orange-700 focus:ring-4 focus:ring-orange-300 transition shadow-lg transform hover:-translate-y-0.5">Create Account</button>
            </form>
            
            <p id="regMsg" class="mt-4 text-sm text-center hidden font-bold"></p>

            <!-- Cross-link to Login Modal -->
            <div class="mt-8 border-t border-gray-100 pt-6 text-center">
                <p class="text-sm text-gray-600 font-medium">Already have an account? 
                    <button type="button" onclick="closeModal('signupModal'); setTimeout(() => openModal('loginModal'), 150);" class="text-orange-600 font-bold hover:text-orange-800 transition hover:underline">Log in here</button>
                </p>
            </div>
        </div>
    </div>

    <!-- Login Modal -->
    <div id="loginModal" class="modal fixed inset-0 bg-gray-900/80 backdrop-blur-md z-[9999] items-center justify-center py-10 hidden">
        <div class="bg-white p-8 rounded-3xl shadow-2xl w-full max-w-md relative m-auto mx-4 sm:mx-auto transform transition-all">
            <button type="button" onclick="closeModal('loginModal')" class="absolute top-5 right-5 text-gray-400 hover:text-gray-800 transition bg-gray-100 hover:bg-gray-200 rounded-full w-8 h-8 flex items-center justify-center"><i class="fa-solid fa-xmark"></i></button>
            
            <div class="text-center mb-8 mt-2">
                <div class="w-16 h-16 bg-gray-100 text-gray-700 rounded-full flex items-center justify-center mx-auto mb-4 text-2xl border border-gray-200 shadow-sm">
                    <i class="fa-solid fa-arrow-right-to-bracket"></i>
                </div>
                <h2 class="text-3xl font-extrabold text-gray-900">Welcome Back</h2>
                <p class="text-gray-500 text-sm mt-2">Log in to access your culinary dashboard.</p>
            </div>

            <form id="loginForm" onsubmit="handleAuth(event, 'login')">
                <input type="hidden" name="action" value="login">
                <div class="mb-4">
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Email Address</label>
                    <div class="relative">
                        <input type="email" name="email" required class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-500 focus:border-gray-500 outline-none bg-gray-50 focus:bg-white transition">
                        <i class="fa-regular fa-envelope absolute left-4 top-3.5 text-gray-400 text-lg"></i>
                    </div>
                </div>
                <div class="mb-6">
                    <label class="block text-sm font-bold text-gray-700 mb-1.5">Password</label>
                    <div class="relative">
                        <input type="password" name="password" required class="w-full pl-11 pr-4 py-3 border border-gray-300 rounded-xl focus:ring-2 focus:ring-gray-500 focus:border-gray-500 outline-none bg-gray-50 focus:bg-white transition">
                        <i class="fa-solid fa-lock absolute left-4 top-3.5 text-gray-400 text-lg"></i>
                    </div>
                </div>
                <button type="submit" class="w-full bg-gray-900 text-white font-bold py-3.5 rounded-xl hover:bg-black focus:ring-4 focus:ring-gray-500 transition shadow-lg transform hover:-translate-y-0.5">Log In</button>
            </form>
            
            <p id="logMsg" class="mt-4 text-sm text-center hidden font-bold"></p>

            <!-- Cross-link to Register Modal -->
            <div class="mt-8 border-t border-gray-100 pt-6 text-center">
                <p class="text-sm text-gray-600 font-medium">Don't have an account yet? 
                    <button type="button" onclick="closeModal('loginModal'); setTimeout(() => openModal('signupModal'), 150);" class="text-orange-600 font-bold hover:text-orange-800 transition hover:underline">Create one now</button>
                </p>
            </div>
        </div>
    </div>

    <!-- Task 4: Cookie Banner -->
    <div id="cookieBanner" class="fixed bottom-0 left-0 right-0 bg-gray-900/95 backdrop-blur border-t border-gray-800 text-white p-4 flex flex-col sm:flex-row justify-between items-center z-[9000] transform translate-y-full transition-transform duration-500 shadow-[0_-10px_40px_rgba(0,0,0,0.3)]">
        <div class="flex items-center mb-4 sm:mb-0">
            <i class="fa-solid fa-cookie-bite text-orange-500 text-2xl mr-3"></i>
            <p class="text-sm text-gray-300">We use cookies to enhance your experience. By continuing to visit this site you agree to our use of cookies. <a href="privacy.php" class="underline text-orange-400 hover:text-orange-300 transition">Learn more</a>.</p>
        </div>
        <div class="flex gap-4 shrink-0">
            <button onclick="acceptCookies()" class="bg-orange-600 hover:bg-orange-700 px-6 py-2.5 rounded-lg text-sm font-bold transition shadow-lg">Accept & Close</button>
        </div>
    </div>

    <!-- Footer with Socials & Policies (Task 4) -->
    <footer class="bg-gray-900 text-white py-12 mt-auto">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid grid-cols-1 md:grid-cols-3 gap-8 items-center">
            <div class="text-center md:text-left">
                <span class="text-2xl font-bold text-orange-500"><i class="fa-solid fa-utensils mr-2"></i>FoodFusion</span>
                <p class="text-gray-400 text-sm mt-3 leading-relaxed">Promoting home cooking and culinary creativity among food enthusiasts globally.</p>
                <p class="text-gray-500 text-xs mt-4">&copy; <?= date("Y") ?> FoodFusion. All rights reserved.</p>
            </div>
            <div class="flex justify-center space-x-6">
                <!-- Social Media Integration -->
                <a href="#" class="text-gray-400 hover:text-blue-500 transform hover:scale-110 transition duration-300"><i class="fa-brands fa-facebook text-2xl"></i></a>
                <a href="#" class="text-gray-400 hover:text-sky-400 transform hover:scale-110 transition duration-300"><i class="fa-brands fa-twitter text-2xl"></i></a>
                <a href="#" class="text-gray-400 hover:text-pink-500 transform hover:scale-110 transition duration-300"><i class="fa-brands fa-instagram text-2xl"></i></a>
                <a href="#" class="text-gray-400 hover:text-red-600 transform hover:scale-110 transition duration-300"><i class="fa-brands fa-youtube text-2xl"></i></a>
            </div>
            <div class="flex justify-center md:justify-end space-x-6 text-sm">
                <a href="privacy.php" class="text-gray-400 hover:text-white transition font-medium">Privacy Policy</a>
                <a href="cookies.php" class="text-gray-400 hover:text-white transition font-medium">Cookie Policy</a>
            </div>
        </div>
    </footer>

    <!-- Global JavaScript -->
    <script>
        // Modal Logic
        function openModal(id) { 
            const modal = document.getElementById(id);
            modal.classList.remove('hidden');
            modal.classList.add('flex');
            document.body.style.overflow = 'hidden'; 
        }
        
        function closeModal(id) { 
            const modal = document.getElementById(id);
            modal.classList.add('hidden');
            modal.classList.remove('flex');
            document.body.style.overflow = 'auto'; 
        }

        window.onclick = function(event) {
            const signup = document.getElementById('signupModal');
            const login = document.getElementById('loginModal');
            if (event.target == signup) closeModal('signupModal');
            if (event.target == login) closeModal('loginModal');
        }

        // AJAX Authentication Form Handler
        async function handleAuth(e, type) {
            e.preventDefault();
            const form = e.target;
            const msgEl = type === 'login' ? document.getElementById('logMsg') : document.getElementById('regMsg');
            const submitBtn = form.querySelector('button[type="submit"]');
            
            const originalText = submitBtn.innerText;
            submitBtn.innerText = 'Processing...';
            submitBtn.disabled = true;
            
            try {
                const response = await fetch('actions/auth.php', {
                    method: 'POST',
                    body: new FormData(form)
                });

                if (!response.ok) {
                    throw new Error(`Server returned a ${response.status} Error.`);
                }

                const data = await response.json();
                
                msgEl.classList.remove('hidden', 'text-green-600', 'text-red-600', 'bg-red-50', 'bg-green-50', 'p-3', 'rounded-lg');
                
                if (data.status === 'success') {
                    msgEl.classList.add('text-green-600', 'bg-green-50', 'p-3', 'rounded-lg');
                } else {
                    msgEl.classList.add('text-red-600', 'bg-red-50', 'p-3', 'rounded-lg');
                }
                
                msgEl.textContent = data.message;
                
                if(data.status === 'success') {
                    if(type === 'login') {
                        // Redirect to User Dashboard upon successful login
                        setTimeout(() => window.location.href = 'landing.php', 1000);
                    } else {
                        form.reset();
                        setTimeout(() => {
                            closeModal('signupModal');
                            openModal('loginModal');
                        }, 2000);
                    }
                }
            } catch (err) {
                console.error("Fetch error:", err);
                msgEl.textContent = "An error occurred connecting to the server.";
                msgEl.classList.remove('hidden', 'text-green-600');
                msgEl.classList.add('text-red-600', 'bg-red-50', 'p-3', 'rounded-lg');
            } finally {
                submitBtn.innerText = originalText;
                submitBtn.disabled = false;
            }
        }

        // Cookie Consent Logic
        document.addEventListener("DOMContentLoaded", () => {
            if (!localStorage.getItem('cookiesAccepted')) {
                setTimeout(() => {
                    document.getElementById('cookieBanner').classList.remove('translate-y-full');
                }, 1000);
            }
        });

        function acceptCookies() {
            localStorage.setItem('cookiesAccepted', 'true');
            document.getElementById('cookieBanner').classList.add('translate-y-full');
        }
    </script>
</body>
</html>