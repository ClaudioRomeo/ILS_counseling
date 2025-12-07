"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import Image from "next/image";
import ReactMarkdown from "react-markdown";

type ChatMessage = {
  role: "user" | "assistant";
  content: string;
};

type StoredConversation = {
  messages: ChatMessage[];
  hasAskedForRedirect: boolean;
};

const STORAGE_KEY = "isv-chat-conversation";

const introMessage: ChatMessage = {
  role: "assistant",
  content:
    "Benvenuto, sono qui per accompagnarti. Qual è la situazione impegnativa che stai vivendo in questo momento?"
};

function loadConversation(): StoredConversation {
  if (typeof window === "undefined") {
    return { messages: [introMessage], hasAskedForRedirect: false };
  }
  const raw = window.localStorage.getItem(STORAGE_KEY);
  if (!raw) {
    return { messages: [introMessage], hasAskedForRedirect: false };
  }
  try {
    const parsed = JSON.parse(raw) as StoredConversation;
    return {
      messages: parsed.messages?.length ? parsed.messages : [introMessage],
      hasAskedForRedirect: Boolean(parsed.hasAskedForRedirect)
    };
  } catch {
    return { messages: [introMessage], hasAskedForRedirect: false };
  }
}

function saveConversation(data: StoredConversation) {
  if (typeof window === "undefined") return;
  window.localStorage.setItem(STORAGE_KEY, JSON.stringify(data));
}

function parseRedirect(content: string): { action: string } | null {
  try {
    const parsed = JSON.parse(content.trim());
    if (parsed && parsed.action === "redirect_to_contact") {
      return parsed;
    }
  } catch {
    return null;
  }
  return null;
}

export default function Home() {
  const [messages, setMessages] = useState<ChatMessage[]>(() => loadConversation().messages);
  const [input, setInput] = useState("");
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState<string | null>(null);
  const [hasAskedForRedirect, setHasAskedForRedirect] = useState<boolean>(
    () => loadConversation().hasAskedForRedirect
  );

  const chatRef = useRef<HTMLDivElement>(null);

  const redirectUrl = useMemo(
    () => process.env.NEXT_PUBLIC_PAGINA_FINALE ?? process.env.PAGINA_FINALE ?? "/",
    []
  );

  useEffect(() => {
    saveConversation({ messages, hasAskedForRedirect });
  }, [messages, hasAskedForRedirect]);

  useEffect(() => {
    if (chatRef.current) {
      chatRef.current.scrollTop = chatRef.current.scrollHeight;
    }
  }, [messages]);

  const handleSend = async () => {
    if (!input.trim() || loading) return;
    setError(null);
    const newMessage: ChatMessage = { role: "user", content: input.trim() };
    const nextMessages = [...messages, newMessage];

    setMessages(nextMessages);
    setInput("");
    setLoading(true);

    try {
      const response = await fetch("/api/isv/chat", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({ messages: nextMessages })
      });

      if (!response.ok) {
        throw new Error("Non sono riuscito a rispondere, riprova tra poco.");
      }

      const data = await response.json();
      const assistantMessage: ChatMessage = data.message ?? {
        role: "assistant",
        content: "Mi dispiace, non ho potuto completare la risposta."
      };

      const finalMessages = [...nextMessages, assistantMessage];
      setMessages(finalMessages);

      if (
        assistantMessage.content
          .toLowerCase()
          .includes("posso reindirizzarti alla pagina per prendere contatto")
      ) {
        setHasAskedForRedirect(true);
      }

      const redirect = parseRedirect(assistantMessage.content);
      if (redirect?.action === "redirect_to_contact" && typeof window !== "undefined") {
        setHasAskedForRedirect(true);
        window.location.href = redirectUrl;
      }
    } catch (err) {
      setError(err instanceof Error ? err.message : "Errore sconosciuto");
    } finally {
      setLoading(false);
    }
  };

  const handleKeyDown = (event: React.KeyboardEvent<HTMLTextAreaElement>) => {
    if (event.key === "Enter" && !event.shiftKey) {
      event.preventDefault();
      handleSend();
    }
  };

  return (
    <div className="page">
      <div className="panel">
        <div className="header">
          <h1 className="title">Il Sepolcro Vuoto · Conversazione</h1>
          <p className="subtitle">
            Uno spazio di ascolto e chiarificazione spirituale. Non è terapia, ma un momento di
            auto-riflessione guidata per attraversare le difficoltà temporanee.
          </p>
        </div>

        <div className="chat" ref={chatRef}>
          {messages.map((message, index) => (
            <div
              key={index}
              className={`message-row ${message.role === "user" ? "user" : "bot"}`}
            >
              {message.role === "assistant" && (
                <div className="avatar">
                  <Image src="/ISV.png" alt="ISV Avatar" width={42} height={42} />
                </div>
              )}

              <div className={`bubble ${message.role === "user" ? "user" : "bot"}`}>
                {message.role === "assistant" ? (
                  <ReactMarkdown>{message.content}</ReactMarkdown>
                ) : (
                  <p>{message.content}</p>
                )}
              </div>
            </div>
          ))}
        </div>

        <div className="input-area">
          <div className="input-shell">
            <textarea
              className="input"
              placeholder="Scrivi ciò che stai vivendo..."
              value={input}
              onChange={(e) => setInput(e.target.value)}
              onKeyDown={handleKeyDown}
              rows={2}
            />
            <button className="send" onClick={handleSend} disabled={loading}>
              {loading ? "..." : "Invia"}
            </button>
          </div>
          <div className="status">
            {loading
              ? "Sto preparando una risposta meditativa..."
              : hasAskedForRedirect
                ? "Se desideri, puoi anche chiedere di essere reindirizzato alla pagina di contatto."
                : "Premi Invio per inviare, Shift+Invio per andare a capo."}
          </div>
          {error && <div className="error">{error}</div>}
        </div>
      </div>
      <div className="footer-marble" aria-hidden="true" />
    </div>
  );
}
