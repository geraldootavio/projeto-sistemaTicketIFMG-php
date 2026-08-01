import React, { useState } from 'react';
import { ScreenName } from '../types';

interface CadastroScreenProps {
  onNavigate: (screen: ScreenName) => void;
}

export const CadastroScreen: React.FC<CadastroScreenProps> = ({ onNavigate }) => {
  const [step, setStep] = useState<1 | 2>(1);
  const [nome, setNome] = useState('');
  const [matricula, setMatricula] = useState('');
  const [cpf, setCpf] = useState('');
  const [email, setEmail] = useState('');
  const [dataNascimento, setDataNascimento] = useState('');
  const [senha, setSenha] = useState('');
  const [erro, setErro] = useState('');
  const [loading, setLoading] = useState(false);

  const handleNextStep = (e: React.FormEvent) => {
    e.preventDefault();
    setErro('');
    if (!nome || !matricula || !cpf || !email) {
      setErro('Por favor, preencha todos os campos do Passo 1.');
      return;
    }
    setStep(2);
  };

  const handleFinalize = async (e: React.FormEvent) => {
    e.preventDefault();
    setErro('');
    if (!dataNascimento || !senha) {
      setErro('Preencha a data de nascimento e crie uma senha.');
      return;
    }

    setLoading(true);

    try {
      const res = await fetch('api/cadastro.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
          nome,
          matricula,
          cpf,
          email,
          data_nascimento: dataNascimento,
          senha,
        }),
      });
      const data = await res.json();

      if (data.status === 'sucesso') {
        alert('Cadastro realizado com sucesso! Faça seu login.');
        onNavigate('login');
      } else {
        setErro(data.mensagem || 'Erro ao cadastrar.');
      }
    } catch (err) {
      setErro('Erro de conexão com o servidor.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div style={{ paddingTop: '1rem' }}>
      <div className="card-box">
        <div style={{ display: 'flex', alignItems: 'center', gap: '0.75rem', marginBottom: '1rem' }}>
          <button
            onClick={() => (step === 2 ? setStep(1) : onNavigate('login'))}
            style={{
              background: 'rgba(52,211,153,0.1)',
              border: '1px solid var(--border-color)',
              color: 'var(--accent-green-light)',
              borderRadius: '50%',
              width: 32,
              height: 32,
              cursor: 'pointer',
              display: 'flex',
              alignItems: 'center',
              justifyContent: 'center',
            }}
          >
            ←
          </button>
          <div>
            <h2 className="card-box-title">Criar Conta Estudante</h2>
            <div className="card-box-subtitle">Passo {step} de 2</div>
          </div>
        </div>

        {/* Indicator Bar */}
        <div style={{ display: 'flex', gap: '0.5rem', marginBottom: '1.25rem' }}>
          <div
            style={{
              flex: 1,
              height: 4,
              borderRadius: 2,
              background: 'var(--accent-green)',
            }}
          />
          <div
            style={{
              flex: 1,
              height: 4,
              borderRadius: 2,
              background: step === 2 ? 'var(--accent-green)' : 'rgba(52,211,153,0.2)',
            }}
          />
        </div>

        {erro && <div className="alerta alerta-erro">{erro}</div>}

        {step === 1 ? (
          <form onSubmit={handleNextStep}>
            <div className="form-group">
              <label className="form-label">Nome Completo</label>
              <input
                type="text"
                className="form-control"
                placeholder="Ex: Matheus Carvalho Ribeiro"
                value={nome}
                onChange={(e) => setNome(e.target.value)}
                required
              />
            </div>

            <div className="form-group">
              <label className="form-label">Número de Matrícula</label>
              <input
                type="text"
                className="form-control"
                placeholder="Ex: 202310045"
                value={matricula}
                onChange={(e) => setMatricula(e.target.value)}
                required
              />
            </div>

            <div className="form-group">
              <label className="form-label">CPF</label>
              <input
                type="text"
                className="form-control"
                placeholder="000.000.000-00"
                value={cpf}
                onChange={(e) => setCpf(e.target.value)}
                required
              />
            </div>

            <div className="form-group">
              <label className="form-label">E-mail Institucional</label>
              <input
                type="email"
                className="form-control"
                placeholder="nome@aluno.ifmg.edu.br"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                required
              />
            </div>

            <button type="submit" className="btn-primary" style={{ marginTop: '1.25rem' }}>
              Continuar para Passo 2 →
            </button>
          </form>
        ) : (
          <form onSubmit={handleFinalize}>
            <div className="form-group">
              <label className="form-label">Data de Nascimento</label>
              <input
                type="date"
                className="form-control"
                value={dataNascimento}
                onChange={(e) => setDataNascimento(e.target.value)}
                required
              />
            </div>

            <div className="form-group">
              <label className="form-label">Crie uma Senha</label>
              <input
                type="password"
                className="form-control"
                placeholder="Mínimo de 6 caracteres"
                value={senha}
                onChange={(e) => setSenha(e.target.value)}
                required
              />
            </div>

            <button type="submit" className="btn-primary" disabled={loading} style={{ marginTop: '1.25rem' }}>
              {loading ? 'Cadastrando...' : 'Finalizar Cadastro ✓'}
            </button>
          </form>
        )}

        <div style={{ textAlign: 'center', marginTop: '1.25rem', fontSize: '0.85rem', color: 'var(--text-muted)' }}>
          Já tem cadastro?{' '}
          <button
            onClick={() => onNavigate('login')}
            style={{
              background: 'none',
              border: 'none',
              color: 'var(--accent-green-light)',
              fontWeight: 700,
              cursor: 'pointer',
              textDecoration: 'underline',
            }}
          >
            Entrar
          </button>
        </div>
      </div>
    </div>
  );
};
