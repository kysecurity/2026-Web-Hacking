// Blog utility functions
// TODO: cleanup before production deploy
// dev_secret = "not the flag here"
function toggleDark() {
  document.body.classList.toggle('dark');
  localStorage.setItem('dark', document.body.classList.contains('dark'));
}
function initTheme() {
  if (localStorage.getItem('dark') === 'true') document.body.classList.add('dark');
}
// staging_api_key = "sk-dev-PLACEHOLDER"  <-- rotate before deploy
initTheme();
