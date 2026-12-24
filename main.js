/* =====================================================
   main.js - page logic for the Beauty Cosmetics Shop
   Loaded on every page, so each part runs only if its
   element exists on the current page.

   Depends on:
     products.js -> PRODUCTS, SALE, isOnSale, getFinalPrice,
                    getProductById, formatPrice
     cart.js     -> addToCart(productId, quantity)  (teammate)
   ===================================================== */

/* ---------- 1. Shared helpers ---------- */

// Build the HTML of one product card
function createProductCard(product) {
  var onSale = isOnSale(product);

  var priceHtml = onSale
    ? '<span class="price-now">' + formatPrice(getFinalPrice(product)) + '</span>' +
      '<span class="price-old">' + formatPrice(product.price) + '</span>'
    : '<span class="price-now">' + formatPrice(product.price) + '</span>';

  var badgeHtml = onSale
    ? '<span class="badge-sale">-' + product.discount + '%</span>'
    : '';

  return (
    '<article class="product-card">' +
      '<a class="card-media" href="product-details.html?id=' + product.id + '">' +
        badgeHtml +
        '<img src="' + product.image + '" alt="' + product.name + '" loading="lazy" ' +
             'data-fallback="true">' +
      '</a>' +
      '<div class="card-body">' +
        '<p class="card-brand">' + product.brand + '</p>' +
        '<h3 class="card-name"><a href="product-details.html?id=' + product.id + '">' + product.name + '</a></h3>' +
        '<div class="price-row">' + priceHtml + '</div>' +
        '<button class="btn btn-small add-btn" type="button" data-id="' + product.id + '">Add to Cart</button>' +
      '</div>' +
    '</article>'
  );
}

// Put a list of products inside a grid element
function renderProducts(list, gridElement) {
  gridElement.innerHTML = list.map(createProductCard).join("");
}

// Call the teammate's addToCart safely and give visual feedback
function handleAddToCart(productId, quantity, button) {
  if (typeof addToCart === "function") {
    addToCart(productId, quantity);
  } else {
    console.warn("addToCart() is not available yet (cart.js).");
  }
  if (button) {
    var oldText = button.textContent;
    button.textContent = "Added ✓";
    button.disabled = true;
    setTimeout(function () {
      button.textContent = oldText;
      button.disabled = false;
    }, 1200);
  }
}

// One click listener for ALL "Add to Cart" buttons in product cards
document.addEventListener("error", function (event) {
  if (event.target && event.target.matches("img[data-fallback]") ) {
    event.target.classList.add("img-missing");
  }
}, true);

document.addEventListener("click", function (event) {
  var printButton = event.target.closest("[data-print-order]");
  if (printButton) {
    window.print();
    return;
  }
  var button = event.target.closest(".add-btn");
  if (!button) return;
  handleAddToCart(Number(button.dataset.id), 1, button);
});

/* ---------- 2. Black Friday bar (added to every page) ---------- */

function showSaleBar() {
  if (!SALE.active) return;

  var maxDiscount = Math.max.apply(null, PRODUCTS.map(function (p) { return p.discount; }));
  var endDate = new Date(SALE.endsOn).toLocaleDateString("en-GB", {
    day: "numeric", month: "long", year: "numeric"
  });

  var bar = document.createElement("div");
  bar.className = "sale-bar";
  bar.setAttribute("role", "note");
  bar.innerHTML =
    '<strong>' + SALE.name + '</strong> - up to ' + maxDiscount +
    '% off selected products. Ends ' + endDate + '. ' +
    '<a href="products.html">Shop now</a>';

  document.body.insertBefore(bar, document.body.firstChild);
}

/* ---------- 3. Home page: featured products ---------- */

function initHomePage() {
  var grid = document.getElementById("featured-grid");
  if (!grid) return;

  var featured = PRODUCTS.filter(function (p) { return p.featured; });
  renderProducts(featured.slice(0, 8), grid);
}

/* ---------- 4. Products page: XML categories + local search ---------- */

function loadCategoriesFromXML(onReady) {
  var xhr = new XMLHttpRequest();
  xhr.onreadystatechange = function () {
    if (xhr.readyState !== 4) return;

    if (xhr.status === 200 && xhr.responseXML) {
      // XML DOM: getElementsByTagName returns all matching category elements.
      var nodes = xhr.responseXML.getElementsByTagName("category");
      var categories = [];
      for (var i = 0; i < nodes.length; i++) {
        var value = nodes[i].textContent.trim();
        if (value) categories.push(value);
      }
      onReady(categories);
    } else {
      // Fallback keeps the shop usable if the XML endpoint is unavailable.
      var fallback = Array.from(new Set(PRODUCTS.map(function (p) { return p.category; })));
      onReady(fallback);
    }
  };
  xhr.open("GET", "categories.php", true);
  xhr.send();
}

function initProductsPage() {
  var grid = document.getElementById("products-grid");
  if (!grid) return;

  var emptyMsg = document.getElementById("empty-msg");
  var searchBox = document.getElementById("search-box");
  var filterContainer = document.getElementById("category-filters");
  var currentCategory = "All";
  var searchTerm = "";

  function showProducts() {
    var list = PRODUCTS.filter(function (p) {
      var matchCategory = currentCategory === "All" || p.category === currentCategory;
      var text = (p.name + " " + p.brand + " " + p.category).toLowerCase();
      var matchSearch = text.indexOf(searchTerm) !== -1;
      return matchCategory && matchSearch;
    });
    renderProducts(list, grid);
    emptyMsg.hidden = list.length > 0;
  }

  function setActiveButton(category) {
    filterContainer.querySelectorAll(".filter-btn").forEach(function (button) {
      var active = button.dataset.category === category;
      button.classList.toggle("active", active);
      button.setAttribute("aria-pressed", active ? "true" : "false");
    });
  }

  function addFilterButton(category) {
    var button = document.createElement("button");
    button.type = "button";
    button.className = "filter-btn";
    button.dataset.category = category;
    button.textContent = category;
    button.addEventListener("click", function () {
      currentCategory = category;
      setActiveButton(category);
      showProducts();
    });
    filterContainer.appendChild(button);
  }

  var requestedCategory = new URLSearchParams(window.location.search).get("category");
  loadCategoriesFromXML(function (categories) {
    filterContainer.textContent = "";
    addFilterButton("All");
    categories.forEach(addFilterButton);

    if (requestedCategory && categories.indexOf(requestedCategory) !== -1) {
      currentCategory = requestedCategory;
    }
    setActiveButton(currentCategory);
    showProducts();
  });

  searchBox.addEventListener("input", function () {
    searchTerm = searchBox.value.trim().toLowerCase();
    showProducts();
  });
}

/* ---------- 5. Product details page ---------- */

function initProductDetailsPage() {
  var container = document.getElementById("product-detail");
  if (!container) return;

  var id = new URLSearchParams(window.location.search).get("id");
  var product = getProductById(id);

  // Product not found
  if (!product) {
    container.innerHTML =
      '<div class="notice">' +
        '<h1>Product not found</h1>' +
        '<p>Sorry, we could not find this product.</p>' +
        '<a class="btn" href="products.html">Back to products</a>' +
      '</div>';
    document.getElementById("related-grid").parentElement.parentElement.hidden = true;
    return;
  }

  document.title = product.name + " | Beauty Cosmetics Shop";

  var onSale = isOnSale(product);
  var saving = product.price - getFinalPrice(product);

  var priceHtml = onSale
    ? '<span class="price-now">' + formatPrice(getFinalPrice(product)) + '</span>' +
      '<span class="price-old">' + formatPrice(product.price) + '</span>' +
      '<span class="badge-sale badge-inline">-' + product.discount + '%</span>'
    : '<span class="price-now">' + formatPrice(product.price) + '</span>';

  container.innerHTML =
    '<div class="detail-media">' +
      '<img src="' + product.image + '" alt="' + product.name + '" ' +
           'data-fallback="true">' +
    '</div>' +
    '<div class="detail-info">' +
      '<p class="card-brand">' + product.brand + ' &middot; ' + product.category + '</p>' +
      '<h1>' + product.name + '</h1>' +
      '<div class="price-row">' + priceHtml + '</div>' +
      (onSale ? '<p class="saving">' + SALE.name + ': you save ' + formatPrice(saving) + '</p>' : '') +
      '<p class="detail-desc">' + product.description + '</p>' +
      '<div class="qty-row">' +
        '<label for="qty">Quantity</label>' +
        '<input id="qty" type="number" min="1" max="10" value="1">' +
      '</div>' +
      '<button class="btn" id="detail-add" type="button">Add to Cart</button>' +
      '<p class="back-link"><a href="products.html">&larr; Back to products</a></p>' +
    '</div>';

  // Add to cart with the chosen quantity
  var qtyInput = document.getElementById("qty");
  document.getElementById("detail-add").addEventListener("click", function () {
    var qty = parseInt(qtyInput.value, 10);
    if (isNaN(qty) || qty < 1) qty = 1;
    if (qty > 10) qty = 10;
    qtyInput.value = qty;
    handleAddToCart(product.id, qty, this);
  });

  // Related products: same category, not the current one, max 4
  var related = PRODUCTS.filter(function (p) {
    return p.category === product.category && p.id !== product.id;
  }).slice(0, 4);
  renderProducts(related, document.getElementById("related-grid"));
}

/* ---------- 6. Contact page: client + server validation ---------- */

function initContactForm() {
  var form = document.getElementById("contact-form");
  if (!form) return;

  var feedback = document.getElementById("form-feedback");
  function showFeedback(text, type) {
    feedback.textContent = text;
    feedback.className = "feedback " + type;
  }

  form.addEventListener("submit", function (event) {
    event.preventDefault();
    var name = form.elements.name.value.trim();
    var email = form.elements.email.value.trim();
    var message = form.elements.message.value.trim();
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    if (name.length < 2) {
      showFeedback("Please enter your name.", "error");
      form.elements.name.focus();
      return;
    }
    if (!emailPattern.test(email)) {
      showFeedback("Please enter a valid email address.", "error");
      form.elements.email.focus();
      return;
    }
    if (message.length < 10) {
      showFeedback("Your message should be at least 10 characters.", "error");
      form.elements.message.focus();
      return;
    }

    showFeedback("Sending your message...", "");
    requestJSON("POST", "contact.php", {
      name: name,
      email: email,
      message: message
    }, function (response) {
      showFeedback(response.message, "success");
      form.reset();
    }, function (response) {
      showFeedback(response.message || "Your message could not be sent.", "error");
    });
  });
}

/* ---------- 7. Start after the server product list is requested ---------- */

function startPageFeatures() {
  showSaleBar();
  initHomePage();
  initProductsPage();
  initProductDetailsPage();
  initContactForm();
  // Other scripts listen for this event to refresh prices and summaries.
  document.dispatchEvent(new Event("productsLoaded"));
}

document.addEventListener("DOMContentLoaded", function () {
  requestJSON("GET", "products.php", null, function (response) {
    if (Array.isArray(response.products) && response.products.length) {
      // Keep the existing PRODUCTS array reference; replace its contents.
      PRODUCTS.splice.apply(PRODUCTS, [0, PRODUCTS.length].concat(response.products));
    }
    startPageFeatures();
  }, function (error) {
    console.warn("Using the local starter catalogue because the products API is unavailable:", error.message);
    startPageFeatures();
  });
});
