import fs from "fs";
import path from "path";

const PROMPT_PATHS = [
  "/root/prompt-di-sistema.txt",
  path.join(process.cwd(), "prompt-di-sistema.txt")
];

export function loadSystemPrompt(): string {
  for (const candidate of PROMPT_PATHS) {
    try {
      if (fs.existsSync(candidate)) {
        return fs.readFileSync(candidate, "utf8");
      }
    } catch (error) {
      // Continue to next path
      console.error(`Impossibile leggere il prompt da ${candidate}:`, error);
    }
  }
  throw new Error("Prompt di sistema non trovato in nessun percorso previsto.");
}
