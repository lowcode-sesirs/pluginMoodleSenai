# local_teste_dev — Atualizar React e Gerar ZIP

Este README descreve o fluxo para atualizar o build do React (aluno-app) dentro do plugin Moodle `local_teste_dev` e gerar o ZIP de instalação.

## Pré-requisitos
- Node.js + npm instalados
- Acesso ao repositório React (aluno-app)
- Acesso à pasta do plugin `local_teste_dev`

## Caminhos usados
- React (source): `C:\Users\DOM\Documents\Sen.AI\aluno-app`
- Build React (dist): `C:\Users\DOM\Documents\Sen.AI\aluno-app\dist`
- Plugin Moodle: `C:\Users\DOM\Downloads\local_teste_dev_v2100020300\local_teste_dev`

## Passo a passo

### 1) Gerar o build do React
No PowerShell, dentro do repo do React:

```powershell
cd "C:\Users\DOM\Documents\Sen.AI\aluno-app"
npm install
npm run build
```

Confirme que o build criou:
- `dist\.vite\manifest.json`
- `dist\assets\*` (JS/CSS)

### 2) Substituir o build dentro do plugin
Remova o conteúdo antigo de `react\` no plugin e copie o novo `dist\`:

```powershell
Remove-Item -Recurse -Force "C:\Users\DOM\Downloads\local_teste_dev_v2100020300\local_teste_dev\react\*"
Copy-Item -Recurse -Force "C:\Users\DOM\Documents\Sen.AI\aluno-app\dist\*" "C:\Users\DOM\Downloads\local_teste_dev_v2100020300\local_teste_dev\react\"
```

### 3) Gerar o ZIP do plugin
Compacte a pasta inteira do plugin:

```powershell
Compress-Archive -Path "C:\Users\DOM\Downloads\local_teste_dev_v2100020300\local_teste_dev\*" `
  -DestinationPath "C:\Users\DOM\Downloads\local_teste_dev_v2100020300\local_teste_dev_v2100020300.zip" `
  -Force
```

## Instalação no Moodle
1. Administração do site → Plugins → Instalar plugins  
2. Envie o ZIP gerado  
3. Conclua o upgrade  
4. Limpe os caches se o Moodle solicitar

## Observações
- O plugin carrega o React a partir de `react/.vite/manifest.json`.
- Sem novo build, o plugin continuará servindo o bundle antigo.
