import re
import unicodedata


def _norm(texto: str) -> str:
    texto = unicodedata.normalize('NFKD', texto.lower())
    return texto.encode('ascii', 'ignore').decode('ascii')


def detectar_categoria(nome: str) -> str:
    n = _norm(nome)
    if re.search(r'\b(vestido|saia|midi|evase)\b', n):
        return 'vestidos'
    if re.search(r'\b(blusa|camisa|regata|body|cropped|top|blusinha)\b', n):
        return 'blusas'
    if re.search(r'\b(calca|legging|pantalona|jogger|flare|wide leg|bermuda|short)\b', n):
        return 'calcas'
    if re.search(r'\b(conjunto|moletom conjunto)\b', n):
        return 'conjuntos'
    if re.search(r'\b(casaco|jaqueta|blazer|sobretudo|cardigan|kimono|trench)\b', n):
        return 'casacos'
    if re.search(r'\b(bolsa|mochila|carteira|clutch|tote|tiracolo)\b', n):
        return 'bolsas'
    if re.search(r'\b(sandalia|scarpin|sapatilha|ankle|mule|bota|tenis)\b', n):
        return 'calcados'
    return 'acessorios'
