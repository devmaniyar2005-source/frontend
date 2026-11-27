window.addEventListener("load", () => {
  const loader = document.getElementById("loader");
  if (loader) {
    setTimeout(() => loader.classList.add("hidden"), 1200);
  }
});

document.addEventListener("DOMContentLoaded", () => {
  const toggleBtn = document.getElementById("menuToggle");
  const navLinks = document.getElementById("navLinks");

  if (toggleBtn && navLinks) {
    toggleBtn.addEventListener("click", () => {
      navLinks.classList.toggle("open");
    });
  }

  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    registerForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const name = document.getElementById("fullName").value.trim();
      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value;
      const confirmPassword = document.getElementById("confirmPassword").value;
      const plan = document.getElementById("plan").value;
      const errorBox = document.getElementById("formError");

      if (password.length < 6) {
        errorBox.textContent = "Password must be at least 6 characters long.";
        errorBox.style.display = "block";
        return;
      }

      if (password !== confirmPassword) {
        errorBox.textContent = "Passwords do not match.";
        errorBox.style.display = "block";
        return;
      }

      const member = { name, email, password, plan };
      localStorage.setItem("pulsefit_member", JSON.stringify(member));
      localStorage.setItem("pulsefit_action", "Membership Registration");
      window.location.href = "thanks.html";
    });
  }

  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const email = document.getElementById("loginEmail").value.trim();
      const password = document.getElementById("loginPassword").value;
      const errorBox = document.getElementById("loginError");
      const saved = JSON.parse(localStorage.getItem("pulsefit_member") || "null");

      if (saved && saved.email === email && saved.password === password) {
        localStorage.setItem("pulsefit_action", "Member Login");
        window.location.href = "thanks.html";
      } else if (email === "demo@pulsefit.com" && password === "123456") {
        localStorage.setItem("pulsefit_action", "Demo Member Login");
        window.location.href = "thanks.html";
      } else {
        errorBox.textContent = "Invalid email or password. Try demo@pulsefit.com / 123456 or register first.";
        errorBox.style.display = "block";
      }
    });
  }

  const contactForm = document.getElementById("contactForm");
  if (contactForm) {
    contactForm.addEventListener("submit", (e) => {
      e.preventDefault();
      localStorage.setItem("pulsefit_action", "Trial & Inquiry Submission");
      window.location.href = "thanks.html";
    });
  }

  const actionText = document.getElementById("actionName");
  if (actionText) {
    const lastAction = localStorage.getItem("pulsefit_action") || "Submission";
    actionText.textContent = lastAction;
  }
});
