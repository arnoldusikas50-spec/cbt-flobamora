<style>
@font-face {
    font-family: 'Bookman Old Style';
    src: url('{{ asset('assets/fonts/bookman/BOOKOS.TTF') }}') format('truetype');
    font-weight: 400;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Bookman Old Style';
    src: url('{{ asset('assets/fonts/bookman/BOOKOSB.TTF') }}') format('truetype');
    font-weight: 700;
    font-style: normal;
    font-display: swap;
}
@font-face {
    font-family: 'Bookman Old Style';
    src: url('{{ asset('assets/fonts/bookman/BOOKOSI.TTF') }}') format('truetype');
    font-weight: 400;
    font-style: italic;
    font-display: swap;
}
@font-face {
    font-family: 'Bookman Old Style';
    src: url('{{ asset('assets/fonts/bookman/BOOKOSBI.TTF') }}') format('truetype');
    font-weight: 700;
    font-style: italic;
    font-display: swap;
}

#print-preview,
#print-preview *:not(i):not([class^="ri-"]):not([class*=" ri-"]) {
    font-family: 'Bookman Old Style', 'DejaVu Serif', serif !important;
}

@media print {
    #print-preview,
    #print-preview *:not(i):not([class^="ri-"]):not([class*=" ri-"]) {
        font-family: 'Bookman Old Style', 'DejaVu Serif', serif !important;
    }
}
</style>
