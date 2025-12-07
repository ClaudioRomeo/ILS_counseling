Voglio che tu crei una pagina di chat per il sito “Il sepolcro vuoto”, destinata ad aiutare gli utenti a riflettere su sé stessi e superare difficoltà temporanee.
Non è terapia: è uno strumento di auto-riflessione spirituale e meditativa.

1. Variabili .env (usare solo queste)

Nella cartella /root/.env sono già presenti queste variabili, e devi utilizzarle come riferimento:

OPENAI_API_KEY=sk-proj-...
MODELLO="gpt-5-nano"
PAGINA_FINALE="https://www.ilsepolcrovuoto.it"


Nota bene: NON devi inventare altre variabili, non usare "gpt-5-nano-2025-08-07". Il valore corretto è esattamente "gpt-5-nano".

2. Prompt di sistema

In /root/ si trova un file:

prompt-di-sistema.txt


Devi leggerlo nel backend e passarne il contenuto come system per la chiamata all’API OpenAI.

Requisito:

Non scrivere inline il prompt di sistema nel codice TypeScript.

Caricalo dal file prompt-di-sistema.txt, anche in produzione.

Esempio (libero, scegli tu la sintassi):

import fs from "fs";
const prompt = fs.readFileSync("/root/prompt-di-sistema.txt", "utf8");


Poi passa prompt come system nel payload verso OpenAI.

3. Debugging richiesto (obbligatorio in development)

In modalità development (verifica process.env.NODE_ENV !== "production"):

Fai console.log() di:

Raw request inviata a OpenAI (payload completo, compreso ruolo system, messaggi user, history, nome modello, ecc.)

Raw response restituita da OpenAI (prima di qualunque parsing JSON o estrazione di campi)

Questo serve a ispezionare:

token utilizzati

formato della risposta (per intercettare JSON del redirect)

eventuali errori di streaming o incomplete response

Rendi facile disattivare il logging

Puoi aggiungere, ad esempio:

DEBUG_ISV_CHAT=true


nel .env e loggare solo se è presente (ma è opzionale).

L’importante è che:

in dev logghi sempre

in production non logghi mai request/response raw

4. Linea grafica spirituale (riassunto focalizzato, invariata)

Sfondo nero/antracite con lievi aloni chiari e luce diffusa, niente oro.

Fascia inferiore con texture marmo (chiaro, venature realistiche).

Pannello centrale con:

leggero effetto marmo satinato

bordo chiaro

ombra morbida

Avatar bot = ISV.png tondo con bordo chiaro.

Bolla utente = a destra, chiaro con bordo neutro.

Bolla bot = a sinistra, bianco caldo con bordo grigio chiaro + possibilità di linea verticale rossa a sinistra.

Supporto Markdown per i messaggi del bot.

(Nessuna estetica “luxury”, nessuna macchia dorata.)

5. Flusso di chat e API (invariato, ma precisato)
Endpoint consigliato
POST /api/isv/chat

Comportamento

Ad ogni invio:

Recupera la history locale (previous messages).

Costruisci il payload completo:

{
  "model": process.env.MODELLO,
  "messages": [
    { "role": "system", "content": PROMPT_DA_FILE },
    { "role": "user", "content": ...history... },
    ...
  ]
}


PROMPT_DA_FILE = contenuto di prompt-di-sistema.txt

Logging richiesto

Prima dell’await openai.chat.completions.create(), fai:

console.log("### RAW REQUEST TO OPENAI ###");
console.log(JSON.stringify(payload, null, 2));


Dopo la risposta:

console.log("### RAW RESPONSE FROM OPENAI ###");
console.log(JSON.stringify(response, null, 2));


Solo in dev.

Poi prosegui con parsing e UI.

6. Frase finale e redirect con JSON (già definito ma ripetuto qui)
Frase obbligatoria del bot per chiusura

Spero di esserti stato utile, tieni presente che un accompagnamento personale è sempre consigliato. Posso reindirizzarti alla pagina per prendere contatto?

Caso risposta affermativa dell’utente

Il modello deve produrre solo JSON:

{
  "action": "redirect_to_contact"
}

Modifica minimamente il prompt di sistema per avere questo comportamento desiderato.

Frontend

Se il messaggio del modello è JSON valido, chiave action === "redirect_to_contact" → fai:

window.location.href = process.env.NEXT_PUBLIC_PAGINA_FINALE 
  ?? process.env.PAGINA_FINALE;

7. Persistenza locale (ok invariata)

localStorage con chiave "isv-chat-conversation".

Salva sempre messages[] + eventuale flag hasAskedForRedirect.

8. Attenzione richiesta

Nel deployment:

Non loggare request/response raw in produzione.

Assicurati di non includere mai OPENAI_API_KEY nei log console, nemmeno in dev, quindi stai attento a non outputtare process.env.OPENAI_API_KEY.

Se logghi i payload, oscurane la chiave API se per caso entra nel log.

Puoi aggiungere un helper:

function safeLog(data: any) {
  const clone = JSON.parse(JSON.stringify(data));
  if (clone.apiKey) clone.apiKey = "***";
  return clone;
}


Ma la cosa migliore è non includere mai la chiave nel payload, quindi nessun problema.