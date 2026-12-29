const mbi = document.getElementById('mbi');
const navLink = document.getElementById('nav-links');

mbi.addEventListener('click', () => {
    navLink.classList.toggle('active');
});
