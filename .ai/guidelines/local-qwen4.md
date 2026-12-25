# Local Qwen4 Server

- A local Qwen4-35B-A3B UD-Q4_K_M model is served by llama.cpp at `http://127.0.0.1:8081/v1` (OpenAI-compatible API, key: `local`).
- Two run configurations share port 8081: 131K context (daily driver, KV cache q8_0) and 256K context (large documents, KV cache q4_0). Never run both at once; stop the current server before starting the other.
- The server ignores the `model` field in requests — answers come from whichever configuration is currently loaded. Match the client's context settings to the running script.
- Before relying on the server, verify exactly one `llama-server` process is listening on 127.0.0.1:8081.
- In Vibe, the 131K variant is registered as the `qwen4-131k` model (provider `qwen4-local`); select it in the model picker while the 131K script is running.
