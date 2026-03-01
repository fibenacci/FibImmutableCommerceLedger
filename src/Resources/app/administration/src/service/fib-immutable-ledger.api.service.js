const { Application, Classes } = Shopware;
const { ApiService } = Classes;

class FibImmutableLedgerApiService extends ApiService {
    constructor(httpClient, loginService, apiEndpoint = 'fib-immutable-ledger') {
        super(httpClient, loginService, apiEndpoint);
        this.name = 'fibImmutableLedgerApiService';
    }

    getSummary() {
        return this.httpClient.get(`/_action/${this.apiEndpoint}/summary`, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }

    verify() {
        return this.httpClient.post(`/_action/${this.apiEndpoint}/verify`, {}, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }

    anchor(payload = {}) {
        return this.httpClient.post(`/_action/${this.apiEndpoint}/anchor`, payload, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }

    export(payload = {}) {
        return this.httpClient.post(`/_action/${this.apiEndpoint}/export`, payload, {
            headers: this.getBasicHeaders(),
        }).then((response) => ApiService.handleResponse(response));
    }
}

Shopware.Service().register('fibImmutableLedgerApiService', () => {
    return new FibImmutableLedgerApiService(
        Application.getContainer('init').httpClient,
        Shopware.Service().get('loginService'),
    );
});

export default FibImmutableLedgerApiService;
