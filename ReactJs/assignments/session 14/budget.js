import { formatRupees } from "./utils.js";

export function checkBudget(total, limit) {
  if (total <= limit) {
    return "Within budget";
  }
  return "Over budget by " + formatRupees(total - limit);
}
