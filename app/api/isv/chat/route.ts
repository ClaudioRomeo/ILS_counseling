import OpenAI from "openai";
import { NextResponse } from "next/server";
import { loadSystemPrompt } from "@/lib/prompt";

type ChatMessage = {
  role: "user" | "assistant";
  content: string;
};

const isDev = process.env.NODE_ENV !== "production";

function shouldLog(): boolean {
  if (!isDev) return false;
  const flag = process.env.DEBUG_ISV_CHAT;
  if (!flag) return true;
  return flag === "true" || flag === "1";
}

function safeLog(data: unknown) {
  try {
    const clone = JSON.parse(JSON.stringify(data));
    if (clone?.apiKey) {
      clone.apiKey = "***";
    }
    return clone;
  } catch {
    return data;
  }
}

export async function POST(request: Request) {
  try {
    const apiKey = process.env.OPENAI_API_KEY;
    if (!apiKey) {
      return NextResponse.json(
        { error: "Chiave OpenAI mancante" },
        { status: 500 }
      );
    }

    const openai = new OpenAI({ apiKey });

    const body = await request.json();
    const { messages } = body as { messages?: ChatMessage[] };

    if (!messages || !Array.isArray(messages)) {
      return NextResponse.json(
        { error: "Formato dei messaggi non valido" },
        { status: 400 }
      );
    }

    const systemPrompt = loadSystemPrompt();
    const payload = {
      model: process.env.MODELLO ?? "gpt-5-nano",
      messages: [
        { role: "system", content: systemPrompt },
        ...messages
      ]
    };

    if (shouldLog()) {
      console.log("### RAW REQUEST TO OPENAI ###");
      console.log(JSON.stringify(safeLog(payload), null, 2));
    }

    const response = await openai.chat.completions.create(payload);

    if (shouldLog()) {
      console.log("### RAW RESPONSE FROM OPENAI ###");
      console.log(JSON.stringify(safeLog(response), null, 2));
    }

    const content =
      response.choices?.[0]?.message?.content ?? "Mi dispiace, non ho una risposta al momento.";

    return NextResponse.json({
      message: {
        role: "assistant",
        content
      }
    });
  } catch (error) {
    console.error("Errore nell'API isv/chat:", error);
    return NextResponse.json(
      { error: "Si è verificato un errore durante la conversazione." },
      { status: 500 }
    );
  }
}
