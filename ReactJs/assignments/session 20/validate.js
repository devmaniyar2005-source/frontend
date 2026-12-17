function validateForm(data) {
  if (!data || typeof data !== "object") {
    return "Invalid form data";
  }

  const title = typeof data.title === "string" ? data.title.trim() : "";
  const subject = typeof data.subject === "string" ? data.subject.trim() : "";

  if (title.length < 3 || title.length > 60) {
    return "Title must be between 3 and 60 characters";
  }

  if (!subject) {
    return "Please choose a subject";
  }

  return "";
}
