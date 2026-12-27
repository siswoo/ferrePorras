// Formato Colombiano: $ 1.250.000
function formatearMoneda(valor) {
    return '$ ' + parseInt(valor).toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}