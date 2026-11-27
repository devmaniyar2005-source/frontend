const SEEDS = [
  {
    id: 1,
    name: "Hybrid Cherry Tomato",
    category: "vegetable",
    tag: "Vegetable",
    image: "images/seed-tomato.svg",
    price: 85,
    pack: "50 Seeds",
    desc: "Sweet, high-yield red cherry tomatoes ideal for kitchen pots and sunny balconies.",
    germination: "92% Tested",
    sunlight: "Full Sun (6-8 hrs)",
    water: "Moderate Daily",
    harvest: "60-70 Days",
    soil: "Well-drained Loamy"
  },
  {
    id: 2,
    name: "Crisp Green Spinach",
    category: "vegetable",
    tag: "Vegetable",
    image: "images/seed-spinach.svg",
    price: 60,
    pack: "120 Seeds",
    desc: "Fast-growing, iron-rich leafy greens ready for multiple tender harvests.",
    germination: "95% Tested",
    sunlight: "Partial to Full Sun",
    water: "Regular Moisture",
    harvest: "35-45 Days",
    soil: "Nutrient Compost"
  },
  {
    id: 3,
    name: "Golden Marigold Giant",
    category: "flower",
    tag: "Flower",
    image: "images/seed-marigold.svg",
    price: 75,
    pack: "80 Seeds",
    desc: "Vibrant golden-orange blooms that brighten gardens and naturally repel pests.",
    germination: "90% Tested",
    sunlight: "Full Sun (6+ hrs)",
    water: "Light to Moderate",
    harvest: "50-60 Days",
    soil: "Sandy Loam"
  },
  {
    id: 4,
    name: "Sunburst Sunflower",
    category: "flower",
    tag: "Flower",
    image: "images/seed-sunflower.svg",
    price: 95,
    pack: "40 Seeds",
    desc: "Tall, cheerful yellow petals with rich dark centers for bright summer yards.",
    germination: "91% Tested",
    sunlight: "Full Direct Sun",
    water: "Moderate",
    harvest: "70-80 Days",
    soil: "Fertile Well-Drained"
  },
  {
    id: 5,
    name: "Sweet Italian Basil",
    category: "herb",
    tag: "Herb",
    image: "images/seed-basil.svg",
    price: 70,
    pack: "100 Seeds",
    desc: "Aromatic culinary basil leaves perfect for indoor windowsills and fresh sauces.",
    germination: "88% Tested",
    sunlight: "Bright Sunlight",
    water: "Keep Soil Moist",
    harvest: "30-40 Days",
    soil: "Moist Organic Mix"
  },
  {
    id: 6,
    name: "Fresh Coriander",
    category: "herb",
    tag: "Herb",
    image: "images/seed-coriander.svg",
    price: 55,
    pack: "150 Seeds",
    desc: "Fragrant Indian dhaniya variety suited for year-round home container growing.",
    germination: "94% Tested",
    sunlight: "Partial Sun (4-5 hrs)",
    water: "Light Daily Spray",
    harvest: "25-35 Days",
    soil: "Loose Cocopeat Mix"
  },
  {
    id: 7,
    name: "Alpine Red Strawberry",
    category: "fruit",
    tag: "Fruit",
    image: "images/seed-strawberry.svg",
    price: 130,
    pack: "35 Seeds",
    desc: "Compact berry plants producing sweet, juicy strawberries in hanging baskets.",
    germination: "85% Tested",
    sunlight: "Full Morning Sun",
    water: "Consistent Moisture",
    harvest: "90-110 Days",
    soil: "Slightly Acidic Loam"
  },
  {
    id: 8,
    name: "Sugar Baby Watermelon",
    category: "fruit",
    tag: "Fruit",
    image: "images/seed-watermelon.svg",
    price: 110,
    pack: "30 Seeds",
    desc: "Sweet, crisp deep-red melons grown on compact vines for warm summer gardens.",
    germination: "90% Tested",
    sunlight: "Full Hot Sun",
    water: "Deep Watering",
    harvest: "75-85 Days",
    soil: "Warm Sandy Loam"
  }
];

let cart = JSON.parse(localStorage.getItem("greensprout_cart") || "[]");

function mainFunction() {
  setTimeout(display, 1400);
}

function display() {
  const loader = document.getElementById("loader");
  const main = document.getElementById("main");
  if (loader) loader.style.display = "none";
  if (main) main.style.display = "block";
  if (typeof AOS !== "undefined") {
    AOS.init({
      duration: 700,
      easing: "ease-out-cubic",
      once: true,
      offset: 60
    });
  }
}

function updateCartBadge() {
  const count = cart.reduce((sum, item) => sum + item.qty, 0);
  document.querySelectorAll(".cart-count").forEach(el => {
    el.textContent = count;
  });
}

function saveCart() {
  localStorage.setItem("greensprout_cart", JSON.stringify(cart));
  updateCartBadge();
}

function addToCart(seedId) {
  const seed = SEEDS.find(s => s.id === seedId);
  if (!seed) return;
  const existing = cart.find(i => i.id === seedId);
  if (existing) {
    existing.qty += 1;
  } else {
    cart.push({ id: seed.id, name: seed.name, price: seed.price, qty: 1 });
  }
  saveCart();
  renderCartModal();
}

function removeFromCart(seedId) {
  cart = cart.filter(i => i.id !== seedId);
  saveCart();
  renderCartModal();
}

function renderSeeds(category = "all") {
  const grid = document.getElementById("seedGrid");
  if (!grid) return;

  const list = category === "all" ? SEEDS : SEEDS.filter(s => s.category === category);
  grid.innerHTML = list.map(seed => `
    <article class="soft-card group overflow-hidden flex flex-col justify-between">
      <div>
        <div class="relative aspect-[1.35] overflow-hidden bg-mint">
          <img src="${seed.image}" alt="${seed.name}" class="h-full w-full object-cover transition duration-500 group-hover:scale-105" />
          <span class="absolute left-4 top-4 rounded-full bg-white/95 px-3 py-1 text-xs font-bold text-brand shadow-sm">${seed.tag}</span>
          <span class="absolute right-4 top-4 rounded-full bg-amber-400 px-3 py-1 text-xs font-extrabold text-ink shadow-sm">${seed.germination}</span>
        </div>
        <div class="p-6 pb-4">
          <div class="flex items-start justify-between gap-2">
            <h3 class="font-display text-xl font-extrabold text-ink">${seed.name}</h3>
            <span class="font-display text-lg font-extrabold text-brand">&#8377;${seed.price}</span>
          </div>
          <p class="mt-2 text-sm leading-6 text-muted">${seed.desc}</p>
          <div class="mt-4 flex flex-wrap gap-2 text-xs font-bold text-brand">
            <span class="rounded-full bg-mint px-3 py-1">${seed.pack}</span>
            <span class="rounded-full bg-amber-50 px-3 py-1 text-amber-700">${seed.harvest}</span>
          </div>
        </div>
      </div>
      <div class="grid grid-cols-2 gap-2.5 px-6 pb-6 pt-2">
        <button type="button" onclick="openSeedDetail(${seed.id})" class="rounded-full border border-black/10 bg-white px-4 py-2.5 text-sm font-bold text-ink transition hover:border-brand hover:bg-mint">Details</button>
        <button type="button" onclick="addToCart(${seed.id})" class="rounded-full bg-brand px-4 py-2.5 text-sm font-bold text-white shadow-md shadow-brand/15 transition hover:bg-brand-dark">Add to Basket</button>
      </div>
    </article>
  `).join("");
}

function openSeedDetail(seedId) {
  const seed = SEEDS.find(s => s.id === seedId);
  const modal = document.getElementById("detailModal");
  const body = document.getElementById("detailContent");
  if (!seed || !modal || !body) return;

  body.innerHTML = `
    <div class="overflow-hidden rounded-2xl bg-mint mb-5 aspect-[1.8]">
      <img src="${seed.image}" alt="${seed.name}" class="h-full w-full object-cover" />
    </div>
    <div class="flex items-center justify-between gap-2">
      <span class="rounded-full bg-mint px-3 py-1 text-xs font-extrabold text-brand">${seed.tag} Seeds</span>
      <span class="font-display text-2xl font-extrabold text-brand">&#8377;${seed.price}</span>
    </div>
    <h3 class="mt-2 font-display text-2xl font-extrabold text-ink">${seed.name}</h3>
    <p class="mt-2 text-sm text-muted">${seed.desc}</p>
    <div class="mt-5 grid grid-cols-2 gap-3 text-sm">
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Germination</span><strong class="text-ink">${seed.germination}</strong></div>
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Sunlight</span><strong class="text-ink">${seed.sunlight}</strong></div>
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Watering</span><strong class="text-ink">${seed.water}</strong></div>
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Harvest</span><strong class="text-ink">${seed.harvest}</strong></div>
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Best Soil</span><strong class="text-ink">${seed.soil}</strong></div>
      <div class="rounded-2xl bg-paper p-3 border border-black/5"><span class="block text-xs font-bold text-muted uppercase">Pack Size</span><strong class="text-ink">${seed.pack}</strong></div>
    </div>
    <button type="button" onclick="addToCart(${seed.id}); closeModal('detailModal');" class="mt-6 w-full rounded-full bg-amber-500 py-3.5 text-sm font-extrabold text-ink shadow-lg shadow-amber-500/20 transition hover:bg-amber-400">Add to Seed Basket</button>
  `;
  modal.classList.remove("hidden");
  modal.classList.add("flex");
}

function renderCartModal() {
  const list = document.getElementById("cartList");
  const totalEl = document.getElementById("cartTotal");
  if (!list || !totalEl) return;

  if (cart.length === 0) {
    list.innerHTML = `<li class="py-8 text-center text-sm text-muted">Your seed basket is currently empty.</li>`;
    totalEl.textContent = "0";
    return;
  }

  let total = 0;
  list.innerHTML = cart.map(item => {
    total += item.price * item.qty;
    return `
      <li class="flex items-center justify-between border-b border-black/5 py-3">
        <div>
          <p class="font-bold text-ink text-sm">${item.name}</p>
          <p class="text-xs text-muted">&#8377;${item.price} &times; ${item.qty}</p>
        </div>
        <button type="button" onclick="removeFromCart(${item.id})" class="rounded-full bg-red-50 px-3 py-1 text-xs font-bold text-red-600 hover:bg-red-100">Remove</button>
      </li>
    `;
  }).join("");
  totalEl.textContent = total;
}

function openCartModal() {
  renderCartModal();
  const modal = document.getElementById("cartModal");
  if (modal) {
    modal.classList.remove("hidden");
    modal.classList.add("flex");
  }
}

function closeModal(id) {
  const modal = document.getElementById(id);
  if (modal) {
    modal.classList.add("hidden");
    modal.classList.remove("flex");
  }
}

function checkoutCart() {
  if (cart.length === 0) return;
  cart = [];
  saveCart();
  localStorage.setItem("greensprout_action", "Seed Order Placement");
  window.location.href = "thanks.html";
}

document.addEventListener("DOMContentLoaded", () => {
  updateCartBadge();
  renderSeeds("all");

  const menuToggle = document.querySelector("#menu-toggle");
  const mobileMenu = document.querySelector("#mobile-menu");
  if (menuToggle && mobileMenu) {
    menuToggle.addEventListener("click", () => {
      const isExpanded = menuToggle.getAttribute("aria-expanded") === "true";
      menuToggle.setAttribute("aria-expanded", String(!isExpanded));
      mobileMenu.classList.toggle("hidden", isExpanded);
    });
    mobileMenu.querySelectorAll("a").forEach(link => {
      link.addEventListener("click", () => {
        menuToggle.setAttribute("aria-expanded", "false");
        mobileMenu.classList.add("hidden");
      });
    });
  }

  document.querySelectorAll(".cat-pill").forEach(btn => {
    btn.addEventListener("click", () => {
      document.querySelectorAll(".cat-pill").forEach(b => b.classList.remove("active"));
      btn.classList.add("active");
      renderSeeds(btn.dataset.category);
    });
  });

  const registerForm = document.getElementById("registerForm");
  if (registerForm) {
    registerForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const name = document.getElementById("fullName").value.trim();
      const email = document.getElementById("email").value.trim();
      const password = document.getElementById("password").value;
      const confirmPassword = document.getElementById("confirmPassword").value;
      const err = document.getElementById("formError");
      if (password.length < 6) {
        err.textContent = "Password must be at least 6 characters.";
        err.classList.remove("hidden");
        return;
      }
      if (password !== confirmPassword) {
        err.textContent = "Passwords do not match.";
        err.classList.remove("hidden");
        return;
      }
      localStorage.setItem("greensprout_user", JSON.stringify({ name, email, password }));
      localStorage.setItem("greensprout_action", "Account Registration");
      window.location.href = "thanks.html";
    });
  }

  const loginForm = document.getElementById("loginForm");
  if (loginForm) {
    loginForm.addEventListener("submit", (e) => {
      e.preventDefault();
      const email = document.getElementById("loginEmail").value.trim();
      const password = document.getElementById("loginPassword").value;
      const err = document.getElementById("loginError");
      const saved = JSON.parse(localStorage.getItem("greensprout_user") || "null");
      if ((saved && saved.email === email && saved.password === password) || (email === "demo@greensprout.com" && password === "123456")) {
        localStorage.setItem("greensprout_action", "Customer Login");
        window.location.href = "thanks.html";
      } else {
        err.textContent = "Invalid credentials. Try demo@greensprout.com / 123456 or register first.";
        err.classList.remove("hidden");
      }
    });
  }

  const contactForm = document.getElementById("contactForm");
  if (contactForm) {
    contactForm.addEventListener("submit", (e) => {
      e.preventDefault();
      localStorage.setItem("greensprout_action", "Garden Support Inquiry");
      window.location.href = "thanks.html";
    });
  }

  const actionEl = document.getElementById("actionName");
  if (actionEl) {
    actionEl.textContent = localStorage.getItem("greensprout_action") || "Request";
  }
});
