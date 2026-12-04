(function () {
  "use strict";

  function qs(selector, root) {
    return (root || document).querySelector(selector);
  }

  function qsa(selector, root) {
    return Array.prototype.slice.call((root || document).querySelectorAll(selector));
  }

  /* ------------------------------------------------
     1. Page Loader (loads first before revealing site)
  ------------------------------------------------ */
  function revealSite() {
    var loader = qs("#loader");
    var mainContent = qs("#main-content");

    if (loader) {
      loader.classList.add("done");
    }
    if (mainContent) {
      mainContent.classList.add("visible");
    }
  }

  window.addEventListener("load", function () {
    setTimeout(revealSite, 1050);
  });

  setTimeout(revealSite, 3500);

  /* ------------------------------------------------
     2. Hamburger Navigation Toggler
  ------------------------------------------------ */
  var burgerBtn = qs("#burger");
  var navMenu = qs("#main-nav");

  if (burgerBtn && navMenu) {
    burgerBtn.addEventListener("click", function () {
      var isOpen = navMenu.classList.toggle("open");
      burgerBtn.classList.toggle("open", isOpen);
      burgerBtn.setAttribute("aria-expanded", String(isOpen));
    });

    qsa("#main-nav a").forEach(function (link) {
      link.addEventListener("click", function () {
        navMenu.classList.remove("open");
        burgerBtn.classList.remove("open");
        burgerBtn.setAttribute("aria-expanded", "false");
      });
    });
  }

  /* ------------------------------------------------
     3. Interactive Hero Slider
  ------------------------------------------------ */
  var slider = qs(".slider");

  if (slider) {
    var track = qs(".track", slider);
    var slides = qsa(".slide", slider);
    var dotsContainer = qs(".dots", slider);
    var prevBtn = qs(".p", slider);
    var nextBtn = qs(".n", slider);
    var currentIndex = 0;
    var autoTimer = null;
    var touchStartX = 0;

    slides.forEach(function (_, idx) {
      var dot = document.createElement("button");
      dot.type = "button";
      dot.setAttribute("aria-label", "Go to slide " + (idx + 1));
      dot.addEventListener("click", function () {
        goToSlide(idx);
      });
      dotsContainer.appendChild(dot);
    });

    function goToSlide(index) {
      currentIndex = (index + slides.length) % slides.length;
      track.style.transform = "translateX(-" + currentIndex * 100 + "%)";

      qsa("button", dotsContainer).forEach(function (dot, idx) {
        dot.classList.toggle("on", idx === currentIndex);
      });

      restartAutoPlay();
    }

    function restartAutoPlay() {
      clearInterval(autoTimer);
      autoTimer = setInterval(function () {
        goToSlide(currentIndex + 1);
      }, 5500);
    }

    if (prevBtn) {
      prevBtn.addEventListener("click", function () {
        goToSlide(currentIndex - 1);
      });
    }

    if (nextBtn) {
      nextBtn.addEventListener("click", function () {
        goToSlide(currentIndex + 1);
      });
    }

    slider.addEventListener("mouseenter", function () {
      clearInterval(autoTimer);
    });

    slider.addEventListener("mouseleave", restartAutoPlay);

    slider.addEventListener("touchstart", function (event) {
      touchStartX = event.touches[0].clientX;
    }, { passive: true });

    slider.addEventListener("touchend", function (event) {
      var deltaX = event.changedTouches[0].clientX - touchStartX;
      if (Math.abs(deltaX) > 45) {
        goToSlide(deltaX > 0 ? currentIndex - 1 : currentIndex + 1);
      }
    }, { passive: true });

    goToSlide(0);
  }

  /* ------------------------------------------------
     4. Quick Career Finder Quiz (Home Page)
  ------------------------------------------------ */
  var quizBtn = qs("#run-quiz");

  if (quizBtn) {
    var recommendations = {
      tech: {
        title: "Recommended Field: Technology & Software",
        careers: "Software Developer, Data Scientist, Cyber Security Analyst",
        courses: "B.Tech CS, BCA / BSc-IT, MCA",
        field: "Technology"
      },
      health: {
        title: "Recommended Field: Healthcare & Medical Sciences",
        careers: "Doctor (MBBS), Physiotherapist, Clinical Pharmacist",
        courses: "MBBS (via NEET), B.Pharm, BPT",
        field: "Healthcare"
      },
      biz: {
        title: "Recommended Field: Business, Finance & Management",
        careers: "Chartered Accountant (CA), Marketing Manager, Business Analyst",
        courses: "B.Com + CA Foundation, BBA, MBA",
        field: "Business"
      },
      creative: {
        title: "Recommended Field: Creative Design & Media",
        careers: "UX / Product Designer, Journalist, Digital Content Strategist",
        courses: "B.Des (NID/UCEED), BA Journalism",
        field: "Creative"
      },
      gov: {
        title: "Recommended Field: Civil Services & Public Administration",
        careers: "IAS, IPS, IFS & State Public Service Officer",
        courses: "Graduation + UPSC Foundation Course",
        field: "Government"
      }
    };

    quizBtn.addEventListener("click", function () {
      var interest = qs("#q-interest").value;
      var stage = qs("#q-stage").value;
      var rec = recommendations[interest] || recommendations.tech;
      var stageNote =
        stage === "10th"
          ? "Focus on choosing the matching 11th–12th stream and building fundamentals."
          : stage === "12th"
          ? "Shortlist top entrance exams and apply to matching undergraduate programs."
          : "Build portfolio projects, certifications, or target postgraduate entrance exams.";

      var resultBox = qs("#quiz-result");
      if (resultBox) {
        resultBox.innerHTML =
          "<h3>" + rec.title + "</h3>" +
          "<p><strong>Top Careers:</strong> " + rec.careers + "<br>" +
          "<strong>Best Courses:</strong> " + rec.courses + "<br>" +
          "<strong>Next Step:</strong> " + stageNote + "</p>" +
          '<div class="btn-row">' +
          '<a class="btn" href="counseling.html?field=' + encodeURIComponent(rec.field) + '">Book ' + rec.field + ' Counseling</a>' +
          '<a class="btn sun" href="courses.html">Compare Courses</a>' +
          "</div>";
        resultBox.style.display = "block";
      }
    });
  }

  /* ------------------------------------------------
     5. Career Prep Checklist (Saved in localStorage)
  ------------------------------------------------ */
  var prepList = qs("#prep-list");

  if (prepList) {
    var prepChecks = qsa("input[type='checkbox']", prepList);
    var savedPrep = {};

    try {
      savedPrep = JSON.parse(localStorage.getItem("cg_prep") || "{}");
    } catch (err) {
      savedPrep = {};
    }

    function updatePrepProgress() {
      var total = prepChecks.length;
      var done = 0;

      prepChecks.forEach(function (box) {
        if (box.checked) {
          done++;
        }
        savedPrep[box.dataset.prep] = box.checked;
      });

      var scoreEl = qs("#prep-score");
      var barEl = qs("#prep-bar-fill");

      if (scoreEl) {
        scoreEl.textContent = done + " / " + total + " Completed";
      }
      if (barEl) {
        barEl.style.width = Math.round((done / total) * 100) + "%";
      }

      try {
        localStorage.setItem("cg_prep", JSON.stringify(savedPrep));
      } catch (err) {
        // Ignore storage errors
      }
    }

    prepChecks.forEach(function (box) {
      box.checked = Boolean(savedPrep[box.dataset.prep]);
      box.addEventListener("change", updatePrepProgress);
    });

    updatePrepProgress();
  }

  /* ------------------------------------------------
     6. Live Search & Category Filter (Careers & Courses)
  ------------------------------------------------ */
  var searchInput = qs("#search");
  var categorySelect = qs("#cat");

  function filterItems() {
    var query = searchInput ? searchInput.value.trim().toLowerCase() : "";
    var selectedCat = categorySelect ? categorySelect.value : "all";
    var visibleCount = 0;

    qsa(".item").forEach(function (card) {
      var matchesText = card.textContent.toLowerCase().indexOf(query) !== -1;
      var matchesCat = selectedCat === "all" || card.dataset.c === selectedCat;
      var show = matchesText && matchesCat;

      card.style.display = show ? "" : "none";
      if (show) {
        visibleCount++;
      }
    });

    var emptyMsg = qs("#empty");
    if (emptyMsg) {
      emptyMsg.style.display = visibleCount === 0 ? "block" : "none";
    }
  }

  if (searchInput) {
    searchInput.addEventListener("input", filterItems);
  }
  if (categorySelect) {
    categorySelect.addEventListener("change", filterItems);
  }

  /* ------------------------------------------------
     7. Bookmark / Save Careers & Courses
  ------------------------------------------------ */
  function getSavedItems() {
    try {
      return JSON.parse(localStorage.getItem("cg_saved") || "[]");
    } catch (err) {
      return [];
    }
  }

  function setSavedItems(items) {
    try {
      localStorage.setItem("cg_saved", JSON.stringify(items));
    } catch (err) {
      // Ignore storage error
    }
  }

  qsa(".save-btn").forEach(function (btn) {
    var label = btn.dataset.save;

    function syncButton() {
      var saved = getSavedItems();
      var exists = saved.indexOf(label) !== -1;
      btn.classList.toggle("saved", exists);
      btn.innerHTML = exists ? "&#9733; Saved" : "&#9734; Save";
    }

    btn.addEventListener("click", function () {
      var saved = getSavedItems();
      var idx = saved.indexOf(label);
      if (idx === -1) {
        saved.push(label);
      } else {
        saved.splice(idx, 1);
      }
      setSavedItems(saved);
      syncButton();
    });

    syncButton();
  });

  /* ------------------------------------------------
     8. Pre-select Interested Field via URL Query Param
  ------------------------------------------------ */
  var fieldSelect = qs("#cc");
  if (fieldSelect && window.location.search) {
    var params = new URLSearchParams(window.location.search);
    var requestedField = params.get("field");
    if (requestedField) {
      qsa("option", fieldSelect).forEach(function (opt) {
        if (opt.value.toLowerCase() === requestedField.toLowerCase()) {
          fieldSelect.value = opt.value;
        }
      });
    }
  }

  /* ------------------------------------------------
     9. Form Validation (All Form Pages)
  ------------------------------------------------ */
  var patterns = {
    email: /^[^\s@]+@[^\s@]+\.[^\s@]{2,}$/,
    phone: /^[6-9]\d{9}$/,
    password: /^(?=.*[A-Za-z])(?=.*\d).{6,}$/
  };

  function validateField(field) {
    var value = field.value.trim();
    var type = field.dataset.v || "";
    var errorMsg = "";

    if (field.required && !value) {
      errorMsg = "This field is required.";
    } else if (value && type === "name" && value.length < 3) {
      errorMsg = "Name must be at least 3 characters.";
    } else if (value && type === "email" && !patterns.email.test(value)) {
      errorMsg = "Enter a valid email address (e.g., name@example.com).";
    } else if (value && type === "phone" && !patterns.phone.test(value)) {
      errorMsg = "Enter a valid 10-digit Indian mobile number.";
    } else if (value && type === "pass" && !patterns.password.test(value)) {
      errorMsg = "Use at least 6 characters with both a letter and a number.";
    } else if (value && type === "match") {
      var target = qs("#" + field.dataset.m);
      if (target && value !== target.value) {
        errorMsg = "Passwords do not match.";
      }
    } else if (value && type === "future-date") {
      var today = new Date().toISOString().split("T")[0];
      if (value < today) {
        errorMsg = "Please choose today or a future date.";
      }
    } else if (value && field.dataset.min && value.length < Number(field.dataset.min)) {
      errorMsg = "Please write at least " + field.dataset.min + " characters.";
    }

    var group = field.closest(".f");
    if (group) {
      group.classList.toggle("bad", Boolean(errorMsg));
      var msgEl = qs(".msg", group);
      if (msgEl) {
        msgEl.textContent = errorMsg;
      }
    }

    return !errorMsg;
  }

  qsa("form[data-form]").forEach(function (form) {
    var fields = qsa("input, select, textarea", form);

    fields.forEach(function (field) {
      field.addEventListener("blur", function () {
        validateField(field);
      });
      field.addEventListener("input", function () {
        var group = field.closest(".f");
        if (group && group.classList.contains("bad")) {
          validateField(field);
        }
      });
    });

    form.addEventListener("submit", function (event) {
      event.preventDefault();

      var allValid = true;
      var firstInvalid = null;

      fields.forEach(function (field) {
        if (field.offsetParent !== null && !validateField(field)) {
          allValid = false;
          if (!firstInvalid) {
            firstInvalid = field;
          }
        }
      });

      var statusBox = qs(".ok", form);
      if (!allValid) {
        if (firstInvalid) {
          firstInvalid.focus();
        }
        if (statusBox) {
          statusBox.style.display = "none";
        }
        return;
      }

      var formType = form.dataset.form;
      var data = {};
      fields.forEach(function (field) {
        if (field.id) {
          data[field.id] = field.value.trim();
        }
      });

      if (statusBox) {
        statusBox.textContent = form.dataset.ok || "Submitted successfully!";
        statusBox.style.background = "";
        statusBox.style.color = "";
        statusBox.style.borderColor = "";
      }

      try {
        if (formType === "counsel") {
          var bookings = JSON.parse(localStorage.getItem("cg_bookings") || "[]");
          bookings.unshift({
            field: data.cc,
            date: data.cd,
            stage: data.cs
          });
          localStorage.setItem("cg_bookings", JSON.stringify(bookings.slice(0, 6)));
        } else if (formType === "register") {
          localStorage.setItem(
            "cg_user",
            JSON.stringify({
              name: data.rname,
              email: data.remail,
              pass: data.rpass
            })
          );
          form.reset();
        } else if (formType === "login") {
          var savedUser = JSON.parse(localStorage.getItem("cg_user") || "null");
          if (!savedUser || savedUser.email !== data.lemail || savedUser.pass !== data.lpass) {
            if (statusBox) {
              statusBox.style.display = "block";
              statusBox.style.background = "#fef2f2";
              statusBox.style.color = "#b91c1c";
              statusBox.style.borderColor = "#fecaca";
              statusBox.textContent = "Invalid email or password. Please register first if you are new.";
            }
            return;
          }
          sessionStorage.setItem("cg_in", savedUser.name);
          setTimeout(renderAccountView, 450);
        }
      } catch (err) {
        // Ignore storage errors
      }

      if (statusBox) {
        statusBox.style.display = "block";
      }

      if (formType !== "login" && formType !== "register") {
        form.reset();
      }
    });
  });

  /* ------------------------------------------------
     10. Account Tabs, Student Dashboard & Nav Label
  ------------------------------------------------ */
  var tabButtons = qsa(".tabs button");

  tabButtons.forEach(function (btn) {
    btn.addEventListener("click", function () {
      tabButtons.forEach(function (other) {
        var active = other === btn;
        other.classList.toggle("on", active);
        other.setAttribute("aria-selected", String(active));
      });

      qsa("form[data-form]").forEach(function (form) {
        form.style.display = form.dataset.form === btn.dataset.t ? "" : "none";
      });
    });
  });

  function renderDashboardLists() {
    var savedList = qs("#saved-list");
    var bookingList = qs("#booking-list");

    if (savedList) {
      var saved = getSavedItems();
      if (saved.length === 0) {
        savedList.innerHTML = '<li>No saved careers or courses yet. Click "Save" on Careers or Courses.</li>';
      } else {
        savedList.innerHTML = saved
          .map(function (item, idx) {
            return (
              "<li><span>" + item + "</span>" +
              '<button type="button" class="remove-mini" data-rm-saved="' + idx + '">Remove</button></li>'
            );
          })
          .join("");

        qsa("[data-rm-saved]", savedList).forEach(function (rmBtn) {
          rmBtn.addEventListener("click", function () {
            var current = getSavedItems();
            current.splice(Number(rmBtn.dataset.rmSaved), 1);
            setSavedItems(current);
            renderDashboardLists();
          });
        });
      }
    }

    if (bookingList) {
      var bookings = [];
      try {
        bookings = JSON.parse(localStorage.getItem("cg_bookings") || "[]");
      } catch (err) {
        bookings = [];
      }

      if (bookings.length === 0) {
        bookingList.innerHTML = '<li>No counseling sessions booked yet. <a href="counseling.html">Book now</a></li>';
      } else {
        bookingList.innerHTML = bookings
          .map(function (b) {
            return "<li><span><strong>" + b.field + "</strong> (" + b.stage + ")</span><span>" + b.date + "</span></li>";
          })
          .join("");
      }
    }
  }

  function renderAccountView() {
    var loggedUser = null;
    try {
      loggedUser = sessionStorage.getItem("cg_in");
    } catch (err) {
      loggedUser = null;
    }

    var navLabel = qs("#nav-user-label");
    if (navLabel) {
      navLabel.textContent = loggedUser ? loggedUser.split(" ")[0] : "Account";
    }

    var authBox = qs("#auth");
    var dashBox = qs("#dash");

    if (!authBox || !dashBox) {
      return;
    }

    authBox.style.display = loggedUser ? "none" : "";
    dashBox.style.display = loggedUser ? "block" : "none";

    if (loggedUser) {
      var nameEl = qs("#uname");
      if (nameEl) {
        nameEl.textContent = loggedUser;
      }
      renderDashboardLists();
    }
  }

  renderAccountView();

  var logoutBtn = qs("#logout");
  if (logoutBtn) {
    logoutBtn.addEventListener("click", function () {
      try {
        sessionStorage.removeItem("cg_in");
      } catch (err) {
        // Ignore storage error
      }
      renderAccountView();
    });
  }

  /* ------------------------------------------------
     11. Dynamic Footer Year
  ------------------------------------------------ */
  var yearEl = qs("#yr");
  if (yearEl) {
    yearEl.textContent = String(new Date().getFullYear());
  }
})();
