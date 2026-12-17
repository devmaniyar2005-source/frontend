export function validateUrl(value) {
  const trimmed = typeof value === "string" ? value.trim() : "";

  if (!trimmed) {
    return "Enter a valid URL";
  }

  try {
    const parsedUrl = new URL(trimmed);

    if (parsedUrl.protocol !== "http:" && parsedUrl.protocol !== "https:") {
      return "Only http or https links are allowed";
    }

    return "";
  } catch (error) {
    return "Enter a valid URL";
  }
}

export function validateForm(data) {
  if (!data || typeof data !== "object") {
    return "Invalid form data";
  }

  const title = typeof data.title === "string" ? data.title.trim() : "";
  const subject = typeof data.subject === "string" ? data.subject.trim() : "";

  if (title.length < 3 || title.length > 60) {
    return "Title must be between 3 and 60 characters";
  }

  const urlError = validateUrl(data.url);
  if (urlError) {
    return urlError;
  }

  if (!subject) {
    return "Please choose a subject";
  }

  return "";
}
