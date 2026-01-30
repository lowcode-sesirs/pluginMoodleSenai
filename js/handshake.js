console.log("Plugin Moodle: Iniciando Handshake na porta 8000...");

fetch("http://localhost:8000/api/moodle/session/handshake", {
  method: "POST",
  headers: {
    "Content-Type": "application/json"
  },
  body: JSON.stringify({
    userid: M.cfg.userid,
    sesskey: M.cfg.sesskey
  })
})
.then(res => res.json())
.then(data => {
  console.log("Sucesso Python:", data);
})
.catch(err => {
  console.error("Erro no handshake:", err);
});
