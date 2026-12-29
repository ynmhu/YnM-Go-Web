// js/ynmszamla.js — hónap váltás a számla táblázatban.
function initYnmszamla() {
  const input = document.getElementById("szamlaMonth");
  if (!input || input.dataset.bound) return;
  input.dataset.bound = "1";
  input.addEventListener("change", async () => {
    const main = document.getElementById("mainContent");
    if (!main || !input.value) return;
    const res = await fetch("inc/ynmszamla.php?month=" + encodeURIComponent(input.value), {cache:"no-store"});
    if (res.ok) { main.innerHTML = await res.text(); initYnmszamla(); }
  });
}
