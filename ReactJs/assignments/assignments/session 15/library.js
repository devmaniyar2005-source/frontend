// Task 1: Book class
class Book {
  constructor(title, author, copies) {
    this.title = title;
    this.author = author;
    this.copies = copies;
  }

  summary() {
    return `${this.title} by ${this.author} (${this.copies} copies)`;
  }
}

// Tasks 2 & 3: Library class
class Library {
  constructor(name) {
    this.name = name;
    this.books = [];
    this.issued = [];
  }

  addBook(book) {
    this.books.push(book);
  }

  findByTitle(title) {
    return this.books.find((book) => book.title === title);
  }

  issueBook(title, memberName) {
    const book = this.findByTitle(title);

    if (!book) {
      return "Book not found";
    }

    if (book.copies <= 0) {
      return "No copies left";
    }

    book.copies -= 1;
    this.issued.push({ title: book.title, memberName });
    return `Issued to ${memberName}`;
  }
}

// --- Task 1: Create 5 Book instances (1 to 4 copies) and log summaries ---
const book1 = new Book("Monsoon Over Gir", "Meera Desai", 3);
const book2 = new Book("The Clockmaker's Secret", "Aarav Patel", 2);
const book3 = new Book("Notes from a Coastal Town", "Neha Kulkarni", 4);
const book4 = new Book("Lanterns on the Sabarmati", "Ritesh Joshi", 1);
const book5 = new Book("The Silent Algorithm", "Priya Nair", 3);

const initialBooks = [book1, book2, book3, book4, book5];

console.log("=== Task 1: Book Summaries ===");
initialBooks.forEach((book) => {
  console.log(book.summary());
});

// --- Task 2: Create Library, add 5 books, and test findByTitle ---
const library = new Library("City Central Library");
initialBooks.forEach((book) => {
  library.addBook(book);
});

console.log("=== Task 2: findByTitle Tests ===");
console.log("Existing title:", library.findByTitle("Monsoon Over Gir"));
console.log("Missing title:", library.findByTitle("Unknown Chronicles"));

// --- Task 3: Test issueBook on the 2-copy book for Kavya, Rohan, and Isha ---
console.log("=== Task 3: issueBook Tests ===");
console.log(library.issueBook("The Clockmaker's Secret", "Kavya"));
console.log(library.issueBook("The Clockmaker's Secret", "Rohan"));
console.log(library.issueBook("The Clockmaker's Secret", "Isha"));
console.log("Issued register:", library.issued);

// --- Task 4: Connect Library to the UI ---
const libraryTitleEl = document.getElementById("libraryTitle");
const bookSelect = document.getElementById("bookSelect");
const memberInput = document.getElementById("memberInput");
const issueBtn = document.getElementById("issueBtn");
const messageEl = document.getElementById("message");
const bookTableBody = document.getElementById("bookTableBody");

libraryTitleEl.textContent = library.name;

function populateBookSelect() {
  bookSelect.innerHTML = "";
  library.books.forEach((book) => {
    const option = document.createElement("option");
    option.value = book.title;
    option.textContent = book.title;
    bookSelect.appendChild(option);
  });
}

function renderBookTable() {
  bookTableBody.innerHTML = "";

  library.books.forEach((book) => {
    const tr = document.createElement("tr");

    const titleTd = document.createElement("td");
    titleTd.textContent = book.title;

    const authorTd = document.createElement("td");
    authorTd.textContent = book.author;

    const copiesTd = document.createElement("td");
    copiesTd.textContent = book.copies;
    if (book.copies === 0) {
      copiesTd.className = "zero-copies";
    }

    tr.appendChild(titleTd);
    tr.appendChild(authorTd);
    tr.appendChild(copiesTd);
    bookTableBody.appendChild(tr);
  });
}

issueBtn.addEventListener("click", () => {
  const selectedTitle = bookSelect.value;
  const memberName = memberInput.value.trim();

  if (!memberName) {
    messageEl.textContent = "Please enter a member name.";
    messageEl.className = "error";
    memberInput.focus();
    return;
  }

  const result = library.issueBook(selectedTitle, memberName);
  messageEl.textContent = result;
  messageEl.className = result.startsWith("Issued to") ? "success" : "error";

  renderBookTable();
  memberInput.value = "";
  memberInput.focus();
});

populateBookSelect();
renderBookTable();
