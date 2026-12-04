package com.smartbiz.retail;

import android.app.Activity;
import android.content.ActivityNotFoundException;
import android.content.Intent;
import android.net.Uri;
import android.os.Bundle;
import android.text.InputType;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ScrollView;
import android.widget.TextView;
import java.net.URI;
import java.net.URISyntaxException;

public final class MainActivity extends Activity {
    @Override
    public void onCreate(Bundle state) {
        super.onCreate(state);
        int padding = Math.round(24 * getResources().getDisplayMetrics().density);
        ScrollView scroll = new ScrollView(this);
        LinearLayout content = new LinearLayout(this);
        content.setOrientation(LinearLayout.VERTICAL);
        content.setPadding(padding, padding, padding, padding);
        content.setOnApplyWindowInsetsListener((view, insets) -> {
            view.setPadding(padding + insets.getSystemWindowInsetLeft(),
                padding + insets.getSystemWindowInsetTop(),
                padding + insets.getSystemWindowInsetRight(),
                padding + insets.getSystemWindowInsetBottom());
            return insets;
        });
        scroll.addView(content);
        setContentView(scroll);

        TextView title = new TextView(this);
        title.setText("RetailHubPh");
        title.setTextSize(28);
        content.addView(title);

        TextView label = new TextView(this);
        label.setText("RetailHubPh server address");
        content.addView(label);

        EditText address = new EditText(this);
        label.setLabelFor(View.generateViewId());
        address.setId(label.getLabelFor());
        address.setSingleLine();
        address.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_URI);
        address.setHint("https://your-server.example/Retail/");
        address.setText(getPreferences(MODE_PRIVATE).getString("server", ""));
        content.addView(address);

        Button open = new Button(this);
        open.setText("Open RetailHubPh");
        open.setOnClickListener(view -> openRetailHubPh(address));
        content.addView(open);
    }

    private void openRetailHubPh(EditText address) {
        String value = address.getText().toString().trim();
        try {
            URI parsed = new URI(value);
            if (!"https".equalsIgnoreCase(parsed.getScheme()) || parsed.getHost() == null
                || parsed.getUserInfo() != null || parsed.getRawQuery() != null
                || parsed.getRawFragment() != null) {
                address.setError("Enter the HTTPS address of your RetailHubPh site.");
                return;
            }
            Uri url = Uri.parse(parsed.toASCIIString()).normalizeScheme();
            startActivity(new Intent(Intent.ACTION_VIEW, url));
            getPreferences(MODE_PRIVATE).edit().putString("server", url.toString()).apply();
        } catch (URISyntaxException exception) {
            address.setError("Enter a valid HTTPS address.");
        } catch (ActivityNotFoundException exception) {
            address.setError("A web browser is required to open RetailHubPh.");
        }
    }
}
