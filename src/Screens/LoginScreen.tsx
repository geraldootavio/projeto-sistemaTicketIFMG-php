import React, { useState } from 'react';
import { ScreenName, Usuario } from '../types';

interface LoginScreenProps {
  onNavigate: (screen: ScreenName) => void;
  onLoginSuccess: (user: Usuario) => void;
}

export const LoginScreen: React.FC<LoginScreenProps> = ({ onNavigate, onLoginSuccess }) => {
  const [matricula, setMatricula] = useState('');
  const [senha, setSenha] = useState('');
  const [showSenha, setShowSenha] = useState(false);
  const [erro, setErro] = useState('');
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setErro('');
    setLoading(true);

    try {
      const res = await fetch('api/auth.php?action=login', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ matricula, senha }),
      });
      const data = await res.json();

      if (data.status === 'sucesso' && data.usuario) {
        onLoginSuccess(data.usuario);
        onNavigate('home');
      } else {
        setErro(data.mensagem || 'Credenciais inválidas.');
      }
    } catch (err) {
      setErro('Erro de conexão com o servidor.');
    } finally {
      setLoading(false);
    }
  };

  return (
    <div style={{ paddingTop: '1rem' }}>
      <div className="card-box" style={{ textAlign: 'center', marginBottom: '1.5rem' }}>
        <div className="mobile-logo-badge" style={{ margin: '0 auto 0.75rem', width: 48, height: 48 }}>
          <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
            <path d="M18 2v6a3 3 0 0 1-3 3 3 3 0 0 1-3-3V2"></path>
            <path d="M15 2v16"></path>
            <path d="M7 2v10a2 2 0 0 0 2 2 2 2 0 0 0 2-2V2"></path>
            <path d="M9 2v20"></path>
          </svg>
        </div>
        <h2 className="card-box-title" style={{ fontSize: '1.25rem' }}>Restaurante Universitário</h2>
        <div className="card-box-subtitle">IFMG · Sistema de Gestão do RU</div>
      </div>

      <div className="card-box">
        <h3 className="card-box-title" style={{ marginBottom: '1rem' }}>Acessar minha conta</h3>

        {erro && <div className="alerta alerta-erro">{erro}</div>}

        <form onSubmit={handleSubmit}>
          <div className="form-group">
            <label className="form-label">Número de Matrícula ou E-mail</label>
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
            <div style={{ display: 'flex', justifyContent: 'space-between', marginBottom: '0.4rem' }}>
              <label className="form-label">Senha</label>
              <a
                href="#"
                onClick={(e) => {
                  e.preventDefault();
                  alert('Procure a recepção do RU ou o suporte acadêmico para redefinir sua senha.');
                }}
                style={{ fontSize: '0.75rem', color: 'var(--accent-green-light)', textDecoration: 'none' }}
              >
                Esqueci a senha
              </a>
            </div>
            <div style={{ position: 'relative' }}>
              <input
                type={showSenha ? 'text' : 'password'}
                className="form-control"
                placeholder="••••••••"
                value={senha}
                onChange={(e) => setSenha(e.target.value)}
                required
              />
              <button
                type="button"
                onClick={() => setShowSenha(!showSenha)}
                style={{
                  position: 'absolute',
                  right: 12,
                  top: '50%',
                  transform: 'translateY(-50%)',
                  background: 'none',
                  border: 'none',
                  color: 'var(--text-muted)',
                  cursor: 'pointer',
                }}
              >
                👁️
              </button>
            </div>
          </div>

          <button type="submit" className="btn-primary" disabled={loading} style={{ marginTop: '1.25rem' }}>
            {loading ? 'Entrando...' : 'Entrar no Painel'}
          </button>
        </form>

        <div style={{ textAlign: 'center', marginTop: '1.25rem', fontSize: '0.85rem', color: 'var(--text-muted)' }}>
          Ainda não tem cadastro?{' '}
          <button
            onClick={() => onNavigate('cadastro')}
            style={{
              background: 'none',
              border: 'none',
              color: 'var(--accent-green-light)',
              fontWeight: 700,
              cursor: 'pointer',
              textDecoration: 'underline',
            }}
          >
            Criar conta
          </button>
        </div>
      </div>
    </div>
  );
};
