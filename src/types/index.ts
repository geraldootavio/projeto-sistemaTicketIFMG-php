export interface Usuario {
  id: number;
  nome: string;
  primeiro_nome: string;
  iniciais: string;
  email: string;
  matricula: string;
  saldo: number;
  tickets_ativos: number;
  payload_catraca: string;
  qrcode_token: string;
}

export interface Cardapio {
  id?: number;
  prato_principal: string;
  opcao_vegetariana: string;
  guarnicao: string;
  salada: string;
  sobremesa: string;
  suco: string;
}

export interface HistoricoItem {
  id: number;
  usuario_id: number;
  tipo: 'compra' | 'consumo';
  valor: string | number;
  descricao: string;
  data_hora: string;
}

export interface ApiResponse<T = any> {
  status: 'sucesso' | 'erro';
  mensagem?: string;
  usuario?: Usuario;
  autenticado?: boolean;
  data_hora_atual?: string;
  saudacao_atual?: string;
  cardapio_hoje?: Cardapio;
  historico?: HistoricoItem[];
  novo_saldo?: number;
  tickets_ativos?: number;
  [key: string]: any;
}

export type ScreenName = 'login' | 'cadastro' | 'home' | 'cardapio' | 'comprar' | 'saldo' | 'historico' | 'pesquisa';
