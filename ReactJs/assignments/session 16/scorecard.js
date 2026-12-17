// Task 1: 11 fictional batters (balls between 5 and 60; Aarav has 45 off 30 -> 150.0)
const batters = [
  { name: "Aarav Patel", runs: 45, balls: 30 },
  { name: "Rohan Mehta", runs: 104, balls: 58 },
  { name: "Kabir Joshi", runs: 36, balls: 24 },
  { name: "Yash Desai", runs: 32, balls: 28 },
  { name: "Harshil Dave", runs: 18, balls: 15 },
  { name: "Parth Trivedi", runs: 24, balls: 19 },
  { name: "Jaydeep Gohil", runs: 12, balls: 10 },
  { name: "Vikram Parmar", runs: 9, balls: 8 },
  { name: "Naman Bhatt", runs: 6, balls: 7 },
  { name: "Siddharth Chauhan", runs: 5, balls: 6 },
  { name: "Manav Solanki", runs: 2, balls: 5 }
];

const scorecardBody = document.getElementById("scorecardBody");
const summaryEl = document.getElementById("summary");
const searchInput = document.getElementById("searchInput");
const searchBtn = document.getElementById("searchBtn");
const findBadge = document.getElementById("findBadge");
const centuryBadge = document.getElementById("centuryBadge");
const allFacedBadge = document.getElementById("allFacedBadge");

// Task 1: Build table rows using map() with strike rate rounded to 1 decimal place
const rowsHTML = batters
  .map((player) => {
    const strikeRate = ((player.runs / player.balls) * 100).toFixed(1);
    return `
      <tr>
        <td>${player.name}</td>
        <td>${player.runs}</td>
        <td>${player.balls}</td>
        <td>${strikeRate}</td>
      </tr>
    `;
  })
  .join("");

scorecardBody.innerHTML = rowsHTML;

// Task 2: Summary line using filter() and reduce()
const thirtyPlusPlayers = batters.filter((p) => p.runs >= 30);
const teamTotal = batters.reduce((sum, p) => sum + p.runs, 0);

summaryEl.textContent = `Players with 30+: ${thirtyPlusPlayers.length} | Team total: ${teamTotal}`;

// Task 3: Status badges using find(), some(), and every() (no loops)
function handleSearch() {
  const query = searchInput.value.trim().toLowerCase();

  if (!query) {
    findBadge.textContent = "Search Result: Enter a batter name above";
    findBadge.className = "badge";
    return;
  }

  const matchedBatter = batters.find(
    (p) => p.name.toLowerCase() === query
  );

  if (matchedBatter) {
    const sr = ((matchedBatter.runs / matchedBatter.balls) * 100).toFixed(1);
    findBadge.textContent = `Found: ${matchedBatter.name} — ${matchedBatter.runs} runs (${matchedBatter.balls} balls, SR ${sr})`;
    findBadge.className = "badge ok";
  } else {
    findBadge.textContent = `Not Found: No batter named "${searchInput.value.trim()}"`;
    findBadge.className = "badge warn";
  }
}

searchBtn.addEventListener("click", handleSearch);

const hasCentury = batters.some((p) => p.runs >= 100);
centuryBadge.textContent = hasCentury
  ? "Century Check (100+): Yes — at least one batter scored a century"
  : "Century Check (100+): No — nobody scored a century";
centuryBadge.className = hasCentury ? "badge ok" : "badge warn";

const allFacedBall = batters.every((p) => p.balls >= 1);
allFacedBadge.textContent = allFacedBall
  ? "All 11 Faced a Ball: Yes — every batter faced at least 1 ball"
  : "All 11 Faced a Ball: No — some batter faced 0 balls";
allFacedBadge.className = allFacedBall ? "badge ok" : "badge warn";

// Task 4: One-line map-reduce alternative comparison in Console
// Replace this expression with the one-liner you get from ChatGPT and verify it matches
const totalRunsAlt = batters.map((p) => p.runs).reduce((a, b) => a + b, 0);

const comparisonStatus = teamTotal === totalRunsAlt ? "Match" : "Mismatch";
console.log(
  `Team Total (reduce): ${teamTotal} | Alternative (totalRunsAlt): ${totalRunsAlt} -> ${comparisonStatus}`
);
